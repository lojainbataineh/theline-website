<?php

namespace App\Shop\Push;

use Illuminate\Support\Facades\Http;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * Standard Web Push (protocol Step 10, item 30) with the site's own VAPID keys, written on PHP's openssl:
 * the payload is encrypted for one browser with "aes128gcm" (RFC 8188 / RFC 8291) and signed with VAPID (RFC 8292).
 * Keys live in .env only (VAPID_PUBLIC_KEY, VAPID_PRIVATE_KEY), made by `php artisan push:keys`.
 */
class WebPush
{
    /** DER prefix of a P-256 SubjectPublicKeyInfo, before the 65-byte uncompressed point. */
    private const SPKI_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /** The push services the site sends to; any other address is refused when a browser subscribes. */
    public const HOSTS = [
        'fcm.googleapis.com',
        'android.googleapis.com',
        '*.push.apple.com',
        'updates.push.services.mozilla.com',
        '*.push.services.mozilla.com',
        '*.notify.windows.com',
    ];

    public static function configured(): bool
    {
        return filled(config('services.webpush.public_key')) && filled(config('services.webpush.private_key'));
    }

    /** True for an https address on one of the known push services. */
    public static function knownEndpoint(string $endpoint): bool
    {
        $parts = parse_url($endpoint);
        if (($parts['scheme'] ?? '') !== 'https' || blank($parts['host'] ?? null)) {
            return false;
        }

        foreach (self::HOSTS as $host) {
            if (str_starts_with($host, '*.') ? str_ends_with($parts['host'], substr($host, 1)) : $parts['host'] === $host) {
                return true;
            }
        }

        return false;
    }

    /**
     * A new VAPID key pair, base64url: the public key is the 65-byte point, the private key its 32-byte secret.
     *
     * @return array{public: string, private: string}
     */
    public static function newKeys(): array
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $ec = openssl_pkey_get_details($key)['ec'];

        return ['public' => self::b64(self::point($ec)), 'private' => self::b64(str_pad($ec['d'], 32, "\0", STR_PAD_LEFT))];
    }

    /**
     * Sends one message to one browser and returns the push service's HTTP status (201 sent, 404 / 410 gone).
     *
     * @param  array{endpoint: string, p256dh: string, auth: string}  $subscription
     */
    public function send(array $subscription, string $payload, int $ttl = 3600, string $topic = ''): int
    {
        $headers = [
            'Authorization' => 'vapid t='.$this->jwt($subscription['endpoint']).', k='.config('services.webpush.public_key'),
            'Content-Encoding' => 'aes128gcm',
            'TTL' => (string) $ttl,
            'Urgency' => 'high',
        ];
        if ($topic !== '') {
            $headers['Topic'] = substr(preg_replace('/[^A-Za-z0-9_-]/', '', $topic), 0, 32);
        }

        return Http::withHeaders($headers)->timeout(10)
            ->withBody(self::encrypt($payload, self::unb64($subscription['p256dh']), self::unb64($subscription['auth'])), 'application/octet-stream')
            ->post($subscription['endpoint'])
            ->status();
    }

    /** The payload encrypted for the browser's key and secret (RFC 8291), as one aes128gcm record. */
    public static function encrypt(string $payload, string $userPublic, string $authSecret): string
    {
        if (strlen($userPublic) !== 65 || strlen($authSecret) !== 16) {
            throw new RuntimeException('Not a Web Push subscription key.');
        }

        $local = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        $localPublic = self::point(openssl_pkey_get_details($local)['ec']);
        $shared = openssl_pkey_derive(self::publicKey($userPublic), $local, 32);

        $ikm = hash_hkdf('sha256', $shared, 32, "WebPush: info\0".$userPublic.$localPublic, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $cipher = openssl_encrypt($payload."\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt.pack('N', 4096).chr(65).$localPublic.$cipher.$tag;
    }

    /** The VAPID token for the push service of [$endpoint], valid 12 hours. */
    private function jwt(string $endpoint): string
    {
        $parts = parse_url($endpoint);
        $subject = config('services.webpush.subject') ?: 'mailto:'.config('shop.contact.email');
        $head = self::b64(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $body = self::b64(json_encode(['aud' => $parts['scheme'].'://'.$parts['host'], 'exp' => time() + 12 * 3600, 'sub' => $subject]));

        openssl_sign("$head.$body", $der, $this->privateKey(), OPENSSL_ALGO_SHA256);

        return "$head.$body.".self::b64(self::rawSignature($der));
    }

    private function privateKey(): OpenSSLAsymmetricKey
    {
        $public = self::unb64((string) config('services.webpush.public_key'));
        $key = openssl_pkey_new(['ec' => [
            'curve_name' => 'prime256v1',
            'd' => self::unb64((string) config('services.webpush.private_key')),
            'x' => substr($public, 1, 32),
            'y' => substr($public, 33, 32),
        ]]);

        return $key ?: throw new RuntimeException('The VAPID keys in .env are not valid.');
    }

    private static function publicKey(string $point): OpenSSLAsymmetricKey
    {
        $pem = "-----BEGIN PUBLIC KEY-----\n".chunk_split(base64_encode(hex2bin(self::SPKI_PREFIX).$point), 64, "\n")."-----END PUBLIC KEY-----\n";

        return openssl_pkey_get_public($pem) ?: throw new RuntimeException('Not a P-256 public key.');
    }

    /** @param  array{x: string, y: string}  $ec */
    private static function point(array $ec): string
    {
        return "\x04".str_pad($ec['x'], 32, "\0", STR_PAD_LEFT).str_pad($ec['y'], 32, "\0", STR_PAD_LEFT);
    }

    /** An ECDSA signature from DER (SEQUENCE of two INTEGERs) to the 64 raw bytes JWT wants. */
    private static function rawSignature(string $der): string
    {
        $offset = 2;
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $length = ord($der[$offset + 1]);
            $parts[] = str_pad(ltrim(substr($der, $offset + 2, $length), "\0"), 32, "\0", STR_PAD_LEFT);
            $offset += 2 + $length;
        }

        return $parts[0].$parts[1];
    }

    public static function b64(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function unb64(string $text): string
    {
        return (string) base64_decode(strtr($text, '-_', '+/'), true);
    }
}
