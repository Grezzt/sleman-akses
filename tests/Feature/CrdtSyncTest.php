<?php

namespace Tests\Feature;

use App\Models\FacilityCategory;
use App\Models\Report;
use App\Models\User;
use App\Services\Crdt\LwwRegister;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class CrdtSyncTest extends TestCase
{
    use DatabaseTransactions;

    public function test_lww_register_ordering_is_deterministic(): void
    {
        $this->assertTrue(LwwRegister::shouldAccept(5, 'node-a', 4, 'node-z'));
        $this->assertFalse(LwwRegister::shouldAccept(4, 'node-z', 5, 'node-a'));
        $this->assertTrue(LwwRegister::shouldAccept(5, 'node-z', 5, 'node-a'));
        $this->assertFalse(LwwRegister::shouldAccept(5, 'node-a', 5, 'node-z'));
        $this->assertFalse(LwwRegister::shouldAccept(5, 'node-a', 5, 'node-a'));
    }

    public function test_report_sync_is_idempotent_and_persists_crdt_metadata(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $category = FacilityCategory::firstOrCreate(
            ['facility_name' => 'Ramp'],
            ['icon_marker' => 'ramp.png']
        );

        $uuid = 'crdt-report-' . uniqid();
        $payload = [
            'uuid' => $uuid,
            'latitude' => '-7.7600',
            'longitude' => '110.3700',
            'photo_url' => 'https://res.cloudinary.com/test/photo.jpg',
            'categories' => [
                ['id' => $category->id, 'available' => true],
            ],
            'crdt_clock' => 7,
            'crdt_node_id' => 'node-a',
        ];

        $this->post('/api/v1/reports', $payload)->assertStatus(201);
        $this->post('/api/v1/reports', $payload)->assertStatus(200);

        $this->assertSame(1, Report::where('uuid', $uuid)->count());
        $this->assertDatabaseHas('reports', [
            'uuid' => $uuid,
            'crdt_clock' => 7,
            'crdt_node_id' => 'node-a',
        ]);
    }
}
