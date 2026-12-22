<?php

namespace App\Shop\Push;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Firebase Cloud Messaging HTTP v1 without an SDK: a service-account JWT signed with openssl is exchanged for an
 * OAuth access token (cached for 50 minutes), which sends one message per device token.
 */
class FcmClient
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /**
     * @var array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private ?array $credentials = null;

    public function enabled(): bool
    {
        return $this->credentials() !== null;
    }

    /**
     * @param  array<string, mixed>  $message  The FCM "message" object without "token"
     */
    public function send(string $token, array $message): Response
    {
        $credentials = $this->credentials() ?? throw new RuntimeException('Firebase credentials are not set.');

        return Http::withToken($this->accessToken())
            ->timeout(10)
            ->post("https://fcm.googleapis.com/v1/projects/{$credentials['project_id']}/messages:send", [
                'message' => ['token' => $token] + $message,
            ]);
    }

    /**
     * FCM answers 404 / UNREGISTERED when the app was removed or the token renewed. Other errors (a bad payload,
     * Firebase down) must never delete a device.
     */
    public static function tokenIsDead(Response $response): bool
    {
        return $response->status() === 404 || $response->json('error.details.0.errorCode') === 'UNREGISTERED';
    }

    private function accessToken(): string
    {
        $credentials = $this->credentials();

        return Cache::remember('fcm_access_token:'.$credentials['client_email'], now()->addMinutes(50), function () use ($credentials): string {
            $response = Http::asForm()->timeout(10)->post($credentials['token_uri'], [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $this->jwt($credentials),
            ]);

            return $response->throw()->json('access_token') ?? throw new RuntimeException('Firebase did not return an access token.');
        });
    }

    /**
     * @param  array{client_email: string, private_key: string, token_uri: string}  $credentials
     */
    private function jwt(array $credentials): string
    {
        $now = time();
        $segments = [
            self::base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])),
            self::base64Url(json_encode([
                'iss' => $credentials['client_email'],
                'scope' => self::SCOPE,
                'aud' => $credentials['token_uri'],
                'iat' => $now,
                'exp' => $now + 3600,
            ])),
        ];

        if (! openssl_sign(implode('.', $segments), $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Could not sign the Firebase token request.');
        }

        $segments[] = self::base64Url($signature);

        return implode('.', $segments);
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string, token_uri: string}|null
     */
    private function credentials(): ?array
    {
        if ($this->credentials !== null) {
            return $this->credentials;
        }

        $path = (string) config('services.fcm.credentials');

        if ($path === '') {
            return null;
        }

        $path = str_starts_with($path, '/') ? $path : base_path($path);

        if (! is_readable($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);

        if (! is_array($json) || ! isset($json['project_id'], $json['client_email'], $json['private_key'])) {
            return null;
        }

        return $this->credentials = [
            'project_id' => $json['project_id'],
            'client_email' => $json['client_email'],
            'private_key' => $json['private_key'],
            'token_uri' => $json['token_uri'] ?? 'https://oauth2.googleapis.com/token',
        ];
    }

    private static function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
