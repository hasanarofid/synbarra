<?php

namespace App\Services\Growth;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class WebPush
{
    public static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    public static function supported(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        return is_string($host) && preg_match('~^https://(?:fcm\.googleapis\.com|(?:[a-z0-9-]+\.)?push\.services\.mozilla\.com|(?:[a-z0-9-]+\.)?push\.apple\.com|(?:[a-z0-9-]+\.)?notify\.windows\.com)/[^\s#]+$~iD', $url) === 1;
    }

    public function send(string $endpoint, int $id): int
    {
        if (! self::supported($endpoint)) throw new RuntimeException('Unsupported push service');
        $audience = 'https://'.parse_url($endpoint, PHP_URL_HOST);
        $token = self::encode(json_encode(['typ' => 'JWT', 'alg' => 'ES256'])).'.'.self::encode(json_encode([
            'aud' => $audience, 'exp' => time() + 3600, 'sub' => config('services.growth_push.subject'),
        ]));
        $key = base64_decode(config('services.growth_push.private_key'), true);
        if (! $key || ! openssl_sign($token, $signature, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Invalid VAPID configuration');
        }
        // OpenSSL returns DER; ES256 JWT uses two fixed-width integers.
        $offset = 2;
        $raw = '';
        for ($i = 0; $i < 2; $i++) {
            $length = ord($signature[$offset + 1]);
            $raw .= str_pad(ltrim(substr($signature, $offset + 2, $length), "\0"), 32, "\0", STR_PAD_LEFT);
            $offset += 2 + $length;
        }
        if (strlen($raw) !== 64) throw new RuntimeException('Invalid ES256 signature');
        return Http::withoutRedirecting()->timeout(5)->withHeaders([
            'Authorization' => 'vapid t='.$token.'.'.self::encode($raw).', k='.config('services.growth_push.public_key'),
            'TTL' => '300', 'Urgency' => 'normal', 'Topic' => 'growth-'.$id,
        ])->withBody('', 'application/octet-stream')->post($endpoint)->status();
    }
}