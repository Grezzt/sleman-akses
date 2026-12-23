<?php

namespace Tests\Feature;

use App\Models\MapLocation;
use App\Models\Report;
use App\Models\User;
use App\Models\Validation;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ExportReportTest extends TestCase
{
    use DatabaseTransactions;

    private function seedPublishedLocation(): MapLocation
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

        $this->actingAs($admin);

        return MapLocation::create([
            'validation_id' => $validation->id,
            'place_name' => 'Fasilitas Ekspor Uji ' . uniqid(),
            'address' => 'Jl. Ekspor No. 1, Sleman',
            'status' => 'active',
            'facility_type' => 'Ramp',
            'latitude' => -7.7118,
            'longitude' => 110.3957,
            'publish_date' => now(),
        ]);
    }

    public function test_admin_can_download_csv_export(): void
    {
        $location = $this->seedPublishedLocation();

        $response = $this->get(route('admin.export.csv'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString($location->place_name, $response->getContent());
    }

    public function test_admin_can_download_geojson_export(): void
    {
        $location = $this->seedPublishedLocation();

        $response = $this->get(route('admin.export.geojson'));

        $response->assertStatus(200);
        $payload = json_decode($response->getContent(), true);
        $this->assertSame('FeatureCollection', $payload['type']);
        $this->assertNotEmpty($payload['features']);
        $names = array_column(array_column($payload['features'], 'properties'), 'place_name');
        $this->assertContains($location->place_name, $names);
    }

    public function test_admin_can_download_pdf_export(): void
    {
        $this->seedPublishedLocation();

        $response = $this->get(route('admin.export.pdf'));

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());
    }

    public function test_export_can_be_filtered_by_period(): void
    {
        $location = $this->seedPublishedLocation();

        $futureCsv = $this->get(route('admin.export.csv', [
            'start_date' => now()->addDay()->toDateString(),
        ]));
        $futureCsv->assertStatus(200);
        $this->assertStringNotContainsString($location->place_name, $futureCsv->getContent());

        $inRangeCsv = $this->get(route('admin.export.csv', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]));
        $inRangeCsv->assertStatus(200);
        $this->assertStringContainsString($location->place_name, $inRangeCsv->getContent());

        $geoJson = $this->get(route('admin.export.geojson', [
            'start_date' => now()->subDay()->toDateString(),
            'end_date' => now()->addDay()->toDateString(),
        ]));
        $geoJson->assertStatus(200);
        $payload = json_decode($geoJson->getContent(), true);
        $this->assertSame(now()->subDay()->toDateString(), $payload['metadata']['start_date']);
        $this->assertSame(now()->addDay()->toDateString(), $payload['metadata']['end_date']);
        $names = array_column(array_column($payload['features'], 'properties'), 'place_name');
        $this->assertContains($location->place_name, $names);
    }
}
