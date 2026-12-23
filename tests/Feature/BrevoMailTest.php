<?php

namespace Tests\Feature;

use App\Mail\Transport\BrevoApiTransport;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Tests\TestCase;

class BrevoMailTest extends TestCase
{
    use DatabaseTransactions;

    public function test_brevo_transport_sends_email_via_api(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<abc@brevo>'], 201),
        ]);

        $transport = new BrevoApiTransport(
            'brevo-test-key',
            'https://api.brevo.com/v3/smtp/email',
            'noreply@sleman.test',
            'Sleman Akses'
        );

        $email = (new Email())
            ->from(new Address('noreply@sleman.test', 'Sleman Akses'))
            ->to(new Address('user@sleman.test', 'Pengguna'))
            ->subject('Reset Password')
            ->html('<p>Reset link</p>')
            ->text('Reset link');

        $sent = $transport->send($email);

        $this->assertNotNull($sent);
        $this->assertSame('<abc@brevo>', $sent->getMessageId());

        Http::assertSent(function (ClientRequest $request) {
            $data = $request->data();

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'brevo-test-key')
                && ($data['sender']['email'] ?? null) === 'noreply@sleman.test'
                && ($data['sender']['name'] ?? null) === 'Sleman Akses'
                && ($data['to'][0]['email'] ?? null) === 'user@sleman.test'
                && ($data['subject'] ?? null) === 'Reset Password'
                && ($data['htmlContent'] ?? null) === '<p>Reset link</p>'
                && ($data['textContent'] ?? null) === 'Reset link';
        });
    }

    public function test_forgot_password_sends_reset_link_via_brevo_api(): void
    {
        Http::fake([
            'https://api.brevo.com/v3/smtp/email' => Http::response(['messageId' => '<reset@brevo>'], 201),
        ]);

        config([
            'mail.default' => 'brevo',
            'mail.mailers.brevo.api_key' => 'brevo-test-key',
            'mail.mailers.brevo.endpoint' => 'https://api.brevo.com/v3/smtp/email',
            'mail.mailers.brevo.sender_email' => 'noreply@sleman.test',
            'mail.mailers.brevo.sender_name' => 'Sleman Akses',
            'mail.from.address' => 'noreply@sleman.test',
            'mail.from.name' => 'Sleman Akses',
        ]);
        Mail::purge('brevo');

        $user = User::factory()->create([
            'email' => 'brevo-' . uniqid() . '@sleman.test',
            'role' => 'user',
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/auth/forgot-password', [
            'email' => $user->email,
        ]);

        $response->assertStatus(200)->assertJson(['success' => true]);

        $this->assertDatabaseHas('password_reset_tokens', [
            'email' => $user->email,
        ]);

        Http::assertSent(function (ClientRequest $request) use ($user) {
            $data = $request->data();
            $html = (string) ($data['htmlContent'] ?? '');
            $text = (string) ($data['textContent'] ?? '');

            return $request->url() === 'https://api.brevo.com/v3/smtp/email'
                && $request->hasHeader('api-key', 'brevo-test-key')
                && ($data['sender']['email'] ?? null) === 'noreply@sleman.test'
                && ($data['to'][0]['email'] ?? null) === $user->email
                && str_contains((string) ($data['subject'] ?? ''), 'Reset Password')
                && (str_contains($html, '/reset-password/') || str_contains($text, '/reset-password/'));
        });
    }
}
