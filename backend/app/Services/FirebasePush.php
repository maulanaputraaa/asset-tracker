<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

// FCM HTTP v1 tanpa dependency tambahan: JWT RS256 ditandatangani openssl, token OAuth di-cache.
class FirebasePush
{
    public function send(array $tokens, string $title, string $body, array $data = []): void
    {
        if ($tokens === []) {
            return;
        }

        $creds = $this->credentials();
        if ($creds === null) {
            Log::warning('Push FCM dilewati: FIREBASE_CREDENTIALS tidak diset atau tidak terbaca.');
            return;
        }

        $access = $this->accessToken($creds);
        if ($access === null) {
            return;
        }

        $url = "https://fcm.googleapis.com/v1/projects/{$creds['project_id']}/messages:send";
        // Data FCM wajib map string => string.
        $payloadData = array_map('strval', $data);

        foreach ($tokens as $token) {
            try {
                // FID (Firebase Installation ID) dikirim lewat field `fid`; token registrasi lama
                // selalu mengandung ':' jadi tetap lewat `token` selama masa transisi.
                $message = [
                    (str_contains($token, ':') ? 'token' : 'fid') => $token,
                    'notification' => ['title' => $title, 'body' => $body],
                ];
                // Array kosong ter-encode jadi [] (JSON list) dan ditolak FCM; kirim hanya bila ada isi.
                if ($payloadData !== []) {
                    $message['data'] = $payloadData;
                }
                $res = Http::withToken($access)->post($url, ['message' => $message]);
                // 404 = UNREGISTERED: token sudah tidak valid, bersihkan.
                if ($res->status() === 404) {
                    DeviceToken::where('token', $token)->delete();
                } elseif ($res->failed()) {
                    Log::warning('Push FCM gagal', ['status' => $res->status(), 'body' => $res->body()]);
                }
            } catch (Throwable $e) {
                Log::warning('Push FCM error: ' . $e->getMessage());
            }
        }
    }

    /** @return array<string, mixed>|null */
    private function credentials(): ?array
    {
        $path = env('FIREBASE_CREDENTIALS');
        if (! is_string($path) || $path === '' || ! is_readable($path)) {
            return null;
        }
        $json = json_decode((string) file_get_contents($path), true);
        if (! is_array($json) || empty($json['client_email']) || empty($json['private_key']) || empty($json['project_id'])) {
            return null;
        }
        return $json;
    }

    /** @param array<string, mixed> $creds */
    private function accessToken(array $creds): ?string
    {
        $cacheKey = 'fcm:access_token:' . md5((string) $creds['client_email']);
        if (is_string($tok = Cache::get($cacheKey)) && $tok !== '') {
            return $tok;
        }

        $b64 = fn (string $s): string => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
        $now = time();
        $header = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $b64(json_encode([
            'iss' => $creds['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));
        $signature = '';
        if (! openssl_sign($header . '.' . $claims, $signature, (string) $creds['private_key'], OPENSSL_ALGO_SHA256)) {
            Log::warning('Push FCM: gagal menandatangani JWT service account.');
            return null;
        }
        $assertion = $header . '.' . $claims . '.' . $b64($signature);

        try {
            $res = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $assertion,
            ]);
        } catch (Throwable $e) {
            Log::warning('Push FCM: gagal minta access token: ' . $e->getMessage());
            return null;
        }
        if (! $res->successful() || ! is_string($res->json('access_token'))) {
            Log::warning('Push FCM: access token ditolak', ['status' => $res->status()]);
            return null;
        }

        $token = $res->json('access_token');
        Cache::put($cacheKey, $token, 3000); // token Google berlaku 1 jam, cache 50 menit

        return $token;
    }
}
