<?php

namespace Tests\Feature;

use App\Models\FacilityCategory;
use App\Models\Report;
use App\Models\User;
use App\Services\ModerationService;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ModerationTest extends TestCase
{
    use DatabaseTransactions;

    public function test_new_report_within_15_meters_is_flagged_as_duplicate(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $category = FacilityCategory::firstOrCreate(
            ['facility_name' => 'Ramp'],
            ['icon_marker' => 'ramp.png']
        );

        $service = app(ReportService::class);
        $payload = [
            'latitude' => -7.7500,
            'longitude' => 110.3660,
            'categories' => [
                ['id' => $category->id, 'available' => true],
            ],
        ];

        $first = $service->createReport($payload, $user->id, 'https://example.com/photo-1.jpg');
        $second = $service->createReport(
            array_merge($payload, ['latitude' => -7.75005, 'longitude' => 110.36605]),
            $user->id,
            'https://example.com/photo-2.jpg'
        );

        $second->refresh();

        $this->assertContains('duplicate_proximity', $second->moderation_flags ?? []);
        $this->assertSame($first->id, $second->duplicate_of_report_id);
        $this->assertNotNull($second->integrity_score);
    }

    public function test_same_location_with_different_facility_categories_is_not_flagged_as_duplicate(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $ramp = FacilityCategory::firstOrCreate(
            ['facility_name' => 'Ramp'],
            ['icon_marker' => 'ramp.png']
        );
        $toilet = FacilityCategory::firstOrCreate(
            ['facility_name' => 'Toilet Difabel'],
            ['icon_marker' => 'toilet.png']
        );

        $service = app(ReportService::class);
        $first = $service->createReport([
            'latitude' => -7.7510,
            'longitude' => 110.3670,
            'categories' => [
                ['id' => $ramp->id, 'available' => true],
                ['id' => $toilet->id, 'available' => false],
            ],
        ], $user->id, 'https://example.com/photo-1.jpg');

        $second = $service->createReport([
            'latitude' => -7.75105,
            'longitude' => 110.36705,
            'categories' => [
                ['id' => $ramp->id, 'available' => false],
                ['id' => $toilet->id, 'available' => true],
            ],
        ], $user->id, 'https://example.com/photo-2.jpg');

        $second->refresh();

        $this->assertNotContains('duplicate_proximity', $second->moderation_flags ?? []);
        $this->assertNull($second->duplicate_of_report_id);
        $this->assertNotSame($first->id, $second->duplicate_of_report_id);
    }

    public function test_report_far_away_is_not_flagged_as_duplicate(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $category = FacilityCategory::firstOrCreate(
            ['facility_name' => 'Ramp'],
            ['icon_marker' => 'ramp.png']
        );

        $service = app(ReportService::class);
        $service->createReport([
            'latitude' => -7.7500,
            'longitude' => 110.3660,
            'categories' => [['id' => $category->id, 'available' => true]],
        ], $user->id, 'https://example.com/photo-1.jpg');

        $second = $service->createReport([
            'latitude' => -7.7520,
            'longitude' => 110.3680,
            'categories' => [['id' => $category->id, 'available' => true]],
        ], $user->id, 'https://example.com/photo-2.jpg');

        $second->refresh();

        $this->assertNotContains('duplicate_proximity', $second->moderation_flags ?? []);
        $this->assertNull($second->duplicate_of_report_id);
    }

    public function test_contributor_integrity_score_is_calculated(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $result = app(ModerationService::class)->contributorIntegrity($user->id);

        $this->assertArrayHasKey('score', $result);
        $this->assertArrayHasKey('label', $result);
        $this->assertGreaterThanOrEqual(0, $result['score']);
        $this->assertLessThanOrEqual(100, $result['score']);
    }
}
