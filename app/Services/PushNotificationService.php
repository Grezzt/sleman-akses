<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PushNotificationService
{
    public function isConfigured(): bool
    {
        $config = config('services.firebase');

        if (empty($config['project_id'])) {
            return false;
        }

        return !empty($this->credentials());
    }

    public function sendToUser(User $user, string $title, string $body, array $data = []): int
    {
        if (!$this->isConfigured()) {
            return 0;
        }

        $tokens = DeviceToken::where('user_id', $user->id)->get();

        if ($tokens->isEmpty()) {
            return 0;
        }

        $accessToken = $this->accessToken();

        if (!$accessToken) {
            return 0;
        }

        $sent = 0;
        $projectId = config('services.firebase.project_id');

        foreach ($tokens as $deviceToken) {
            $token = $deviceToken->token;

            try {
                $response = Http::withToken($accessToken)
                    ->acceptJson()
                    ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", $this->buildPayload(
                        $token,
                        $title,
                        $body,
                        $data,
                        (bool) ($deviceToken->sound_enabled ?? true)
                    ));

                if ($response->successful()) {
                    $sent++;
                } elseif (in_array($response->status(), [400, 404], true)) {
                    $error = (string) $response->json('error.details.0.errorCode', $response->body());
                    if (str_contains($error, 'UNREGISTERED') || str_contains($response->body(), 'UNREGISTERED') || $response->status() === 404) {
                        DeviceToken::where('token', $token)->delete();
                    }
                }
            } catch (Throwable $e) {
                Log::warning('FCM push failed', ['user_id' => $user->id, 'error' => $e->getMessage()]);
            }
        }

        return $sent;
    }

    public function buildPayload(string $token, string $title, string $body, array $data = [], bool $soundEnabled = true): array
    {
        $stringData = [];
        foreach ($data as $key => $value) {
            $stringData[(string) $key] = is_scalar($value) || $value === null ? (string) $value : json_encode($value);
        }

        $androidNotification = [
            'channel_id' => $soundEnabled ? 'sleman_akses_reports' : 'sleman_akses_reports_silent',
        ];

        if ($soundEnabled) {
            $androidNotification['sound'] = 'default';
        }

        $apnsAps = ['badge' => 1];
        if ($soundEnabled) {
            $apnsAps['sound'] = 'default';
        }

        return [
            'message' => [
                'token' => $token,
                'notification' => [
                    'title' => $title,
                    'body' => $body,
                ],
                'data' => $stringData,
                'android' => [
                    'priority' => 'high',
                    'notification' => $androidNotification,
                ],
                'apns' => [
                    'payload' => [
                        'aps' => $apnsAps,
                    ],
                ],
            ],
        ];
    }

    private function accessToken(): ?string
    {
        $projectId = (string) config('services.firebase.project_id');
        $cacheKey = 'firebase_access_token_' . $projectId;

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $credentials = $this->credentials();
        if (!$credentials) {
            return null;
        }

        try {
            $now = time();
            $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $this->base64UrlEncode(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));

            $unsigned = $header . '.' . $claims;
            $signature = '';
            $signed = openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);

            if (!$signed) {
                return null;
            }

            $jwt = $unsigned . '.' . $this->base64UrlEncode($signature);

            $response = Http::asForm()->post($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if (!$response->successful()) {
                Log::warning('Firebase OAuth token request failed', ['status' => $response->status()]);
                return null;
            }

            $token = $response->json('access_token');
            $expiresIn = (int) $response->json('expires_in', 3600);

            if (!is_string($token) || $token === '') {
                return null;
            }

            Cache::put($cacheKey, $token, max(60, $expiresIn - 120));

            return $token;
        } catch (Throwable $e) {
            Log::warning('Firebase access token error: ' . $e->getMessage());
            return null;
        }
    }

    private function credentials(): ?array
    {
        $raw = config('services.firebase.service_account_json');
        $path = config('services.firebase.service_account_path');

        if ((!is_string($raw) || trim($raw) === '') && is_string($path) && $path !== '' && is_file($path)) {
            $raw = file_get_contents($path);
        }

        if (!is_string($raw) || trim($raw) === '') {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        if (empty($decoded['client_email']) || empty($decoded['private_key'])) {
            return null;
        }

        return $decoded;
    }

    private function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
