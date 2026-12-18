<?php

namespace App\Services\EnglishCoach;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleIdTokenVerifier
{
    /**
     * Verify the RS256 signature with Google's rotating public certificates and check claims.
     *
     * @return array{sub: string, email: string, name: string, picture: ?string, email_verified: bool}
     */
    public function verify(string $idToken): array
    {
        $allowedClientIds = config('services.google.allowed_client_ids', []);

        if (empty($allowedClientIds)) {
            throw new RuntimeException('Google OAuth client IDs are not configured on the server.');
        }

        $parts = explode('.', $idToken);
        if (count($parts) !== 3) {
            throw new RuntimeException('Malformed Google ID token.');
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = $parts;
        $header = json_decode($this->decodeSegment($encodedHeader), true);
        $payload = json_decode($this->decodeSegment($encodedPayload), true);
        $signature = $this->decodeSegment($encodedSignature);
        if (! is_array($header) || ! is_array($payload) || ($header['alg'] ?? null) !== 'RS256'
            || ! is_string($header['kid'] ?? null) || $header['kid'] === '') {
            throw new RuntimeException('Malformed Google ID token.');
        }

        $issuer = $payload['iss'] ?? null;
        if (! in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw new RuntimeException('Invalid Google token issuer.');
        }

        $audience = $payload['aud'] ?? null;
        if (! in_array($audience, $allowedClientIds, true)) {
            throw new RuntimeException('Google token audience does not match allowed client IDs.');
        }

        $expiresAt = $payload['exp'] ?? null;
        if (! is_int($expiresAt) || $expiresAt <= time()) {
            throw new RuntimeException('Google ID token has expired.');
        }

        $subject = $payload['sub'] ?? null;
        $email = is_string($payload['email'] ?? null) ? strtolower(trim($payload['email'])) : '';
        if (! is_string($subject) || trim($subject) === '' || strlen($subject) > 191
            || strlen($email) > 255 || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ($payload['email_verified'] ?? null) !== true) {
            throw new RuntimeException('Google account must have a verified email and valid subject.');
        }

        $certificate = $this->certificates()[$header['kid']] ?? null;
        if (! is_string($certificate)
            || openssl_verify($encodedHeader.'.'.$encodedPayload, $signature, $certificate, OPENSSL_ALGO_SHA256) !== 1) {
            throw new RuntimeException('Invalid Google token signature.');
        }

        $name = is_string($payload['name'] ?? null) ? trim($payload['name']) : '';
        $picture = $payload['picture'] ?? null;

        return [
            'sub' => $subject,
            'email' => $email,
            'name' => mb_substr($name !== '' ? $name : explode('@', $email)[0], 0, 255),
            'picture' => is_string($picture) && strlen($picture) <= 255 && str_starts_with($picture, 'https://') ? $picture : null,
            'email_verified' => true,
        ];
    }

    private function decodeSegment(string $segment): string
    {
        if (! preg_match('/\A[A-Za-z0-9_-]+\z/', $segment)) {
            throw new RuntimeException('Invalid Google token encoding.');
        }

        $decoded = base64_decode(strtr($segment, '-_', '+/'), true);
        if ($decoded === false) {
            throw new RuntimeException('Invalid Google token encoding.');
        }

        return $decoded;
    }

    private function certificates(): array
    {
        $cacheKey = 'english-coach:google-signing-certificates';
        $cached = Cache::get($cacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $response = Http::timeout(8)->get('https://www.googleapis.com/oauth2/v1/certs')->throw();
        $certificates = $response->json();
        if (! is_array($certificates) || $certificates === []) {
            throw new RuntimeException('Google signing certificates unavailable.');
        }

        if (preg_match('/\bmax-age=(\d+)/i', $response->header('Cache-Control'), $match)) {
            $ttl = min(3600, (int) $match[1]) - (int) $response->header('Age');
            if ($ttl > 0) {
                Cache::put($cacheKey, $certificates, $ttl);
            }
        }

        return $certificates;
    }
}
