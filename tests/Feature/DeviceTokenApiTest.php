<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PushNotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DeviceTokenApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_user_can_register_and_remove_device_token(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        Sanctum::actingAs($user);

        $token = 'fcm-test-token-' . uniqid();

        $this->postJson('/api/v1/notifications/device-token', [
            'token' => $token,
            'platform' => 'android',
            'device_name' => 'Pixel Test',
            'sound_enabled' => false,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('device_tokens', [
            'user_id' => $user->id,
            'token' => $token,
            'sound_enabled' => false,
        ]);

        $this->deleteJson('/api/v1/notifications/device-token', [
            'token' => $token,
        ])->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseMissing('device_tokens', ['token' => $token]);
    }

    public function test_inactive_user_is_blocked_by_active_middleware(): void
    {
        $user = User::factory()->create(['role' => 'user', 'is_active' => false]);
        $token = $user->createToken('mobile')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/profile')
            ->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Akun Anda telah dinonaktifkan oleh administrator.',
            ]);
    }

    public function test_push_payload_is_valid_when_configured(): void
    {
        $payload = app(PushNotificationService::class)->buildPayload(
            'device-token-123',
            'Laporan Disetujui',
            'Laporan Anda telah disetujui.',
            ['report_id' => 10, 'status' => 'approved']
        );

        $this->assertSame('device-token-123', $payload['message']['token']);
        $this->assertSame('Laporan Disetujui', $payload['message']['notification']['title']);
        $this->assertSame('10', $payload['message']['data']['report_id']);
        $this->assertSame('sleman_akses_reports', $payload['message']['android']['notification']['channel_id']);
    }

    public function test_push_payload_uses_silent_channel_when_sound_disabled(): void
    {
        $payload = app(PushNotificationService::class)->buildPayload(
            'device-token-123',
            'Laporan Disetujui',
            'Laporan Anda telah disetujui.',
            ['report_id' => 10],
            false
        );

        $this->assertSame('sleman_akses_reports_silent', $payload['message']['android']['notification']['channel_id']);
        $this->assertArrayNotHasKey('sound', $payload['message']['android']['notification']);
        $this->assertArrayNotHasKey('sound', $payload['message']['apns']['payload']['aps']);
    }
}
