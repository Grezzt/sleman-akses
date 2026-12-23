<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthInactiveTest extends TestCase
{
    use DatabaseTransactions;

    public function test_inactive_user_cannot_login_via_api(): void
    {
        $user = User::factory()->create([
            'email' => 'inactive-' . uniqid() . '@sleman.test',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'is_active' => false,
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'Akun Anda telah dinonaktifkan.',
            ]);
    }
}
