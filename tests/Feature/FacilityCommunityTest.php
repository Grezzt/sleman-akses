<?php

namespace Tests\Feature;

use App\Models\FacilityConfirmation;
use App\Models\MapLocation;
use App\Models\Report;
use App\Models\User;
use App\Models\Validation;
use App\Notifications\CommunityRecommendationNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FacilityCommunityTest extends TestCase
{
    use DatabaseTransactions;

    private function createPublishedLocation(): MapLocation
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $report = Report::create([
            'user_id' => $reporter->id,
            'latitude' => -7.7200,
            'longitude' => 110.3600,
            'photo_url' => 'https://res.cloudinary.com/test/photo.jpg',
        ]);

        $validation = Validation::create([
            'user_id' => $admin->id,
            'report_id' => $report->id,
            'approval_status' => 'approved',
            'validation_date' => now(),
        ]);

        return MapLocation::create([
            'validation_id' => $validation->id,
            'place_name' => 'Fasilitas Komunitas ' . uniqid(),
            'address' => 'Jl. Komunitas No. 2, Sleman',
            'status' => 'active',
            'facility_type' => 'UMUM',
            'latitude' => -7.7200,
            'longitude' => 110.3600,
            'publish_date' => now(),
        ]);
    }

    public function test_public_can_view_community_summary_and_public_comments(): void
    {
        $location = $this->createPublishedLocation();

        $userA = User::factory()->create(['full_name' => 'Budi Santoso', 'role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($userA);
        $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'conf-a-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'still_valid',
            'comment' => 'Masih sesuai saat saya kunjungi.',
            'crdt_clock' => 1,
            'crdt_node_id' => 'node-a',
        ])->assertStatus(201);

        $userB = User::factory()->create(['full_name' => 'Siti Aminah', 'role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($userB);
        $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'conf-b-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'changed',
            'comment' => 'Ramp sudah rusak.',
            'crdt_clock' => 1,
            'crdt_node_id' => 'node-b',
        ])->assertStatus(201);

        $response = $this->getJson('/api/v1/map/' . $location->id . '/community');
        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.summary.still_valid_count', 1)
            ->assertJsonPath('data.summary.changed_count', 1)
            ->assertJsonPath('data.summary.comment_count', 2);

        $comments = collect($response->json('data.comments'));
        $this->assertTrue($comments->contains(fn ($c) => $c['author_name'] === 'Budi S.' && $c['comment'] === 'Masih sesuai saat saya kunjungi.'));
        $this->assertTrue($comments->contains(fn ($c) => $c['author_name'] === 'Siti A.' && $c['status'] === 'changed'));
    }

    public function test_confirmation_conflict_is_resolved_with_lww_register(): void
    {
        $location = $this->createPublishedLocation();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $first = $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'lww-1-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'changed',
            'comment' => 'Versi baru',
            'crdt_clock' => 5,
            'crdt_node_id' => 'node-a',
        ])->assertStatus(201);

        $this->assertDatabaseHas('facility_confirmations', [
            'map_location_id' => $location->id,
            'user_id' => $user->id,
            'status' => 'changed',
            'comment' => 'Versi baru',
            'crdt_clock' => 5,
            'crdt_node_id' => 'node-a',
        ]);

        // Clock lebih lama dari perangkat lain harus ditolak (tidak overwrite).
        $stale = $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'lww-2-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'still_valid',
            'comment' => 'Versi lama',
            'crdt_clock' => 4,
            'crdt_node_id' => 'node-b',
        ])->assertStatus(200);
        $stale->assertJsonPath('data.accepted', false)->assertJsonPath('data.confirmation.status', 'changed');

        // Clock sama: tie-breaker node_id lebih besar menang.
        $tie = $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'lww-3-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'still_valid',
            'comment' => 'Menang tie-break',
            'crdt_clock' => 5,
            'crdt_node_id' => 'node-z',
        ])->assertStatus(200);
        $tie->assertJsonPath('data.accepted', true)
            ->assertJsonPath('data.confirmation.status', 'still_valid')
            ->assertJsonPath('data.confirmation.comment', 'Menang tie-break');

        // Retry UUID yang sama idempoten.
        $retry = $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => $tie->json('data.confirmation.uuid'),
            'map_location_id' => $location->id,
            'status' => 'changed',
            'crdt_clock' => 99,
            'crdt_node_id' => 'node-z',
        ])->assertStatus(200);
        $retry->assertJsonPath('data.idempotent', true);
        $this->assertSame(1, FacilityConfirmation::where('map_location_id', $location->id)->where('user_id', $user->id)->count());
    }

    public function test_changed_confirmations_create_admin_recommendation_without_changing_status(): void
    {
        Notification::fake();
        config(['services.community.recommendation_threshold' => 2]);

        $location = $this->createPublishedLocation();
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);

        foreach (['user-one', 'user-two'] as $index => $name) {
            $user = User::factory()->create(['full_name' => $name, 'role' => 'user', 'is_active' => true]);
            Sanctum::actingAs($user);

            $this->postJson('/api/v1/facility-confirmations', [
                'uuid' => 'rec-' . $index . '-' . uniqid(),
                'map_location_id' => $location->id,
                'status' => 'changed',
                'comment' => 'Sudah berubah ' . $index,
                'crdt_clock' => 1,
                'crdt_node_id' => 'node-' . $index,
            ])->assertStatus(201);
        }

        $location->refresh();
        $this->assertSame('active', $location->status);
        $this->assertNotNull($location->community_recommended_at);
        Notification::assertSentTo($admin, CommunityRecommendationNotification::class);

        $this->actingAs($admin)
            ->get(route('admin.community.index'))
            ->assertStatus(200)
            ->assertSee($location->place_name);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertStatus(200)
            ->assertSee('Rekomendasi Komunitas');
    }

    public function test_admin_can_hide_and_show_public_comment(): void
    {
        $location = $this->createPublishedLocation();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($user);

        $confirmationId = $this->postJson('/api/v1/facility-confirmations', [
            'uuid' => 'hide-1-' . uniqid(),
            'map_location_id' => $location->id,
            'status' => 'changed',
            'comment' => 'Komentar akan disembunyikan',
            'crdt_clock' => 1,
            'crdt_node_id' => 'node-a',
        ])->assertStatus(201)->json('data.confirmation.confirmation_id');

        $this->actingAs($admin)
            ->post(route('admin.community.toggle_visibility', $confirmationId))
            ->assertRedirect();

        $this->assertDatabaseHas('facility_confirmations', [
            'id' => $confirmationId,
            'is_visible' => false,
            'hidden_by' => $admin->id,
        ]);

        $this->getJson('/api/v1/map/' . $location->id . '/community')
            ->assertStatus(200)
            ->assertJsonPath('data.summary.changed_count', 0)
            ->assertJsonPath('data.summary.comment_count', 0)
            ->assertJsonCount(0, 'data.comments');

        $this->actingAs($admin)
            ->post(route('admin.community.toggle_visibility', $confirmationId))
            ->assertRedirect();

        $this->assertDatabaseHas('facility_confirmations', [
            'id' => $confirmationId,
            'is_visible' => true,
        ]);
    }
}
