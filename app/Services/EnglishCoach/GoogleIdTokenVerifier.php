<?php

namespace App\Services\EnglishCoach;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleIdTokenVerifier
{
    /**
     * Verify a Google ID token against Google's tokeninfo endpoint and strict claim checks.
     *
     * @return array{sub: string, email: string, name: string, picture: ?string, email_verified: bool}
     */
    public function verify(string $idToken): array
    {
        $allowedClientIds = config('services.google.allowed_client_ids', []);

        if (empty($allowedClientIds)) {
            throw new RuntimeException('Google OAuth client IDs are not configured on the server.');
        }

        $response = Http::timeout(8)->get('https://oauth2.googleapis.com/tokeninfo', [
            'id_token' => $idToken,
        ]);

        if (! $response->successful()) {
            throw new RuntimeException('Invalid or expired Google ID token.');
        }

        $payload = $response->json();

        if (! is_array($payload)) {
            throw new RuntimeException('Malformed Google token payload.');
        }

        $issuer = (string) ($payload['iss'] ?? '');
        if (! in_array($issuer, ['accounts.google.com', 'https://accounts.google.com'], true)) {
            throw new RuntimeException('Invalid Google token issuer.');
        }

        $audience = (string) ($payload['aud'] ?? '');
        if (! in_array($audience, $allowedClientIds, true)) {
            throw new RuntimeException('Google token audience does not match allowed client IDs.');
        }

        $expiresAt = (int) ($payload['exp'] ?? 0);
        if ($expiresAt <= time()) {
            throw new RuntimeException('Google ID token has expired.');
        }

        $subject = trim((string) ($payload['sub'] ?? ''));
        $email = strtolower(trim((string) ($payload['email'] ?? '')));
        $emailVerified = filter_var($payload['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($subject === '' || $email === '' || ! $emailVerified) {
            throw new RuntimeException('Google account must have a verified email and valid subject.');
        }

        return [
            'sub' => $subject,
            'email' => $email,
            'name' => trim((string) ($payload['name'] ?? explode('@', $email)[0])),
            'picture' => isset($payload['picture']) ? (string) $payload['picture'] : null,
            'email_verified' => true,
        ];
    }
}
