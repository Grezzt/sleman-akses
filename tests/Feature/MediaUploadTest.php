<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Services\PhotoUploadService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MediaUploadTest extends TestCase
{
    use DatabaseTransactions;

    public function test_authenticated_user_can_upload_report_photo_via_backend(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $expectedUrl = 'https://res.cloudinary.com/demo/image/upload/v1/reports/1/photo.jpg';

        $this->mock(PhotoUploadService::class, function ($mock) use ($expectedUrl) {
            $mock->shouldReceive('upload')
                ->once()
                ->andReturn($expectedUrl);
        });

        $response = $this->post('/api/v1/media/upload', [
            'photo' => UploadedFile::fake()->image('photo.jpg', 100, 100),
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.photo_url', $expectedUrl);
    }

    public function test_guest_cannot_upload_report_photo(): void
    {
        $response = $this->postJson('/api/v1/media/upload');

        $response->assertStatus(401);
    }

    public function test_destroy_deletes_all_comma_separated_photo_urls(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $report = Report::create([
            'user_id' => $user->id,
            'latitude' => -7.75,
            'longitude' => 110.36,
            'photo_url' => 'https://res.cloudinary.com/demo/image/upload/v1/a.jpg,https://res.cloudinary.com/demo/image/upload/v1/b.jpg',
        ]);

        $this->mock(PhotoUploadService::class, function ($mock) {
            $mock->shouldReceive('delete')->twice();
        });

        $response = $this->deleteJson('/api/v1/media/' . $report->id);

        $response->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertNull($report->fresh()->photo_url);
    }
}
