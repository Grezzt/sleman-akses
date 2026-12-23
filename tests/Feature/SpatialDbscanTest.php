<?php

namespace Tests\Feature;

use App\Models\MapLocation;
use App\Models\Report;
use App\Models\User;
use App\Models\Validation;
use App\Services\Spatial\DbscanService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class SpatialDbscanTest extends TestCase
{
    use DatabaseTransactions;

    private function seedActiveLocation(User $admin, User $reporter, float $lat, float $lng, string $name): MapLocation
    {
        $report = Report::create([
            'user_id' => $reporter->id,
            'latitude' => $lat,
            'longitude' => $lng,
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
            'place_name' => $name,
            'address' => 'Jl. DBSCAN Uji, Sleman',
            'status' => 'active',
            'facility_type' => 'UMUM',
            'latitude' => $lat,
            'longitude' => $lng,
            'publish_date' => now(),
        ]);
    }

    public function test_dbscan_clusters_active_locations_and_ignores_inactive(): void
    {
        MapLocation::query()->update(['status' => 'inactive']);

        $admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $reporter = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->seedActiveLocation($admin, $reporter, -7.7500, 110.3600, 'Titik DBSCAN A');
        $this->seedActiveLocation($admin, $reporter, -7.75005, 110.36005, 'Titik DBSCAN B');
        $this->seedActiveLocation($admin, $reporter, -7.75010, 110.36010, 'Titik DBSCAN C');

        $analysis = app(DbscanService::class)->run(800.0, 3);

        $this->assertSame(3, $analysis['summary']['total_facilities']);
        $this->assertSame(1, $analysis['summary']['total_clusters']);
        $this->assertSame(17, $analysis['summary']['total_kapanewon']);
        $this->assertSame(1, count($analysis['clusters']));
        $this->assertSame(3, $analysis['clusters'][0]['points_count']);
        $this->assertSame(16, $analysis['summary']['blank_spot_count']);
        $this->assertGreaterThan(0, $analysis['summary']['blank_spot_ratio']);
    }
}
