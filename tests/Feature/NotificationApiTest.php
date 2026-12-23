<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\User;
use App\Notifications\ReportStatusNotification;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class NotificationApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_list_mark_read_and_delete_notifications(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $report = Report::create([
            'user_id' => $user->id,
            'latitude' => -7.75,
            'longitude' => 110.36,
            'photo_url' => 'https://res.cloudinary.com/test/photo.jpg',
        ]);

        $user->notify(new ReportStatusNotification($report, 'approved', 'Data valid'));

        Sanctum::actingAs($user);

        $list = $this->getJson('/api/v1/notifications');
        $list->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.unread_count', 1)
            ->assertJsonPath('data.notifications.0.title', 'Laporan Disetujui')
            ->assertJsonPath('data.notifications.0.report_id', $report->id);

        $notificationId = $list->json('data.notifications.0.id');

        $this->patchJson('/api/v1/notifications/' . $notificationId . '/read')
            ->assertStatus(200)
            ->assertJsonPath('data.unread_count', 0);

        $this->assertDatabaseHas('notifications', [
            'id' => $notificationId,
        ]);
        $this->assertNotNull($user->notifications()->whereKey($notificationId)->first()->read_at);

        $this->deleteJson('/api/v1/notifications/' . $notificationId)
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertDatabaseMissing('notifications', ['id' => $notificationId]);
    }
}
