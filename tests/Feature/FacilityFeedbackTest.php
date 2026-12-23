<?php

namespace Tests\Feature;

use App\Models\FacilityCategory;
use App\Models\FacilityFeedback;
use App\Models\MapLocation;
use App\Models\Report;
use App\Models\User;
use App\Models\Validation;
use App\Notifications\FacilityFeedbackStatusNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FacilityFeedbackTest extends TestCase
{
    use DatabaseTransactions;

    private function createPublishedLocation(array $overrides = []): MapLocation
    {
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $report = Report::create([
            'user_id' => $reporter->id,
            'latitude' => -7.7118,
            'longitude' => 110.3957,
            'photo_url' => 'https://res.cloudinary.com/test/photo.jpg',
        ]);

        $validation = Validation::create([
            'user_id' => $admin->id,
            'report_id' => $report->id,
            'approval_status' => 'approved',
            'validation_date' => now(),
        ]);

        return MapLocation::create(array_merge([
            'validation_id' => $validation->id,
            'place_name' => 'Fasilitas Uji Pengaduan ' . uniqid(),
            'address' => 'Jl. Uji No. 1, Sleman',
            'status' => 'active',
            'facility_type' => 'KESEHATAN',
            'latitude' => -7.7118,
            'longitude' => 110.3957,
            'publish_date' => now(),
        ], $overrides));
    }

    public function test_guest_cannot_submit_facility_feedback(): void
    {
        $location = $this->createPublishedLocation();

        $this->postJson('/api/v1/facility-feedbacks', [
            'map_location_id' => $location->id,
            'categories' => ['not_exist'],
        ])->assertStatus(401);
    }

    public function test_user_can_submit_facility_feedback_idempotently(): void
    {
        $location = $this->createPublishedLocation();
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $payload = [
            'uuid' => 'feedback-uuid-' . uniqid(),
            'map_location_id' => $location->id,
            'categories' => ['not_exist', 'photo_outdated'],
            'note' => 'Bangunan sudah dibongkar.',
            'latitude' => -7.7118,
            'longitude' => 110.3957,
            'crdt_clock' => 3,
            'crdt_node_id' => 'node-a',
        ];

        $first = $this->postJson('/api/v1/facility-feedbacks', $payload);
        $first->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.categories.0', 'not_exist');

        $second = $this->postJson('/api/v1/facility-feedbacks', $payload);
        $second->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSame(1, FacilityFeedback::where('uuid', $payload['uuid'])->count());
        $this->assertDatabaseHas('facility_feedbacks', [
            'uuid' => $payload['uuid'],
            'user_id' => $user->id,
            'crdt_clock' => 3,
            'crdt_node_id' => 'node-a',
        ]);
    }

    public function test_reject_requires_note_and_notifies_reporter(): void
    {
        Notification::fake();

        $location = $this->createPublishedLocation();
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($reporter);

        $id = $this->postJson('/api/v1/facility-feedbacks', [
            'map_location_id' => $location->id,
            'categories' => ['other'],
            'note' => 'Tidak yakin',
        ])->assertStatus(201)->json('data.feedback_id');

        $this->actingAs($admin)
            ->post(route('admin.facility-feedbacks.reject', $id), ['evaluation_note' => ''])
            ->assertSessionHasErrors('evaluation_note');

        $this->actingAs($admin)
            ->post(route('admin.facility-feedbacks.reject', $id), ['evaluation_note' => 'Foto kurang jelas.'])
            ->assertRedirect(route('admin.facility-feedbacks.show', $id));

        $this->assertDatabaseHas('facility_feedbacks', [
            'id' => $id,
            'status' => 'rejected',
            'evaluation_note' => 'Foto kurang jelas.',
        ]);

        Notification::assertSentTo($reporter, FacilityFeedbackStatusNotification::class);
    }

    public function test_approve_deactivates_facility_and_excludes_it_from_public_and_aggregates(): void
    {
        Notification::fake();

        $location = $this->createPublishedLocation();
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($reporter);

        $feedbackId = $this->postJson('/api/v1/facility-feedbacks', [
            'map_location_id' => $location->id,
            'categories' => ['not_exist'],
            'note' => 'Fasilitas sudah dibongkar.',
        ])->assertStatus(201)->json('data.feedback_id');

        $this->actingAs($admin)
            ->post(route('admin.facility-feedbacks.approve', $feedbackId), [
                'deactivate' => '1',
                'evaluation_note' => 'Terverifikasi tidak ada.',
            ])
            ->assertRedirect(route('admin.facility-feedbacks.show', $feedbackId));

        $location->refresh();
        $this->assertSame('inactive', $location->status);
        $this->assertNotNull($location->inactive_at);
        $this->assertNotNull($location->inactive_feedback_id);
        $this->assertDatabaseHas('map_location_histories', [
            'map_location_id' => $location->id,
            'facility_feedback_id' => $feedbackId,
            'action' => 'deactivated',
        ]);

        Notification::assertSentTo($reporter, FacilityFeedbackStatusNotification::class);

        // Publik tidak lagi melihat fasilitas.
        $this->getJson('/api/v1/map')->assertStatus(200);
        $mapIds = collect($this->getJson('/api/v1/map')->json('data'))->pluck('location_id')->all();
        $this->assertNotContains($location->id, $mapIds);
        $this->getJson('/api/v1/map/' . $location->id)->assertStatus(404);

        // Admin tetap melihat fasilitas dengan label Tidak Aktif.
        $this->actingAs($admin)
            ->get(route('admin.map.index', ['per_page' => 50]))
            ->assertStatus(200)
            ->assertSee($location->place_name)
            ->assertSee('Tidak Aktif');

        // Tidak masuk ekspor publik GeoJSON.
        $geoJson = $this->actingAs($admin)->get(route('admin.export.geojson'));
        $geoJson->assertStatus(200);
        $names = array_column(array_column(json_decode($geoJson->getContent(), true)['features'], 'properties'), 'place_name');
        $this->assertNotContains($location->place_name, $names);
    }

    public function test_approve_can_update_facility_photo_from_feedback(): void
    {
        $location = $this->createPublishedLocation();
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        Sanctum::actingAs($reporter);

        $newPhoto = 'https://res.cloudinary.com/test/new-photo.jpg';
        $feedbackId = $this->postJson('/api/v1/facility-feedbacks', [
            'map_location_id' => $location->id,
            'categories' => ['photo_outdated'],
            'note' => 'Foto baru.',
            'photo_url' => $newPhoto,
        ])->assertStatus(201)->json('data.feedback_id');

        $this->actingAs($admin)
            ->post(route('admin.facility-feedbacks.approve', $feedbackId), [
                'use_feedback_photo' => '1',
            ])
            ->assertRedirect(route('admin.facility-feedbacks.show', $feedbackId));

        $location->refresh();
        $this->assertSame($newPhoto, $location->photo_url);
        $this->assertDatabaseHas('map_location_histories', [
            'map_location_id' => $location->id,
            'action' => 'photo_updated',
        ]);

        $this->getJson('/api/v1/map/' . $location->id)
            ->assertStatus(200)
            ->assertJsonPath('data.photo_url', $newPhoto);
    }
}
