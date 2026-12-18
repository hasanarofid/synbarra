<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\UserSocialAccount;
use App\Services\EnglishCoach\GoogleIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Mockery;
use Tests\TestCase;

class EnglishCoachAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_sign_in_never_grants_superadmin_based_on_email(): void
    {
        $mock = Mockery::mock(GoogleIdTokenVerifier::class);
        $mock->shouldReceive('verify')
            ->once()
            ->with('valid-admin-id-token-1234567890')
            ->andReturn([
                'sub' => 'google-sub-admin-001',
                'email' => 'hasanarofid@gmail.com',
                'name' => 'Hasan Arofid',
                'picture' => 'https://example.com/avatar.jpg',
                'email_verified' => true,
            ]);

        $this->app->instance(GoogleIdTokenVerifier::class, $mock);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-admin-id-token-1234567890',
            'platform' => 'android',
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('user.email', 'hasanarofid@gmail.com')
            ->assertJsonPath('user.role', 'learner')
            ->assertJsonPath('user.is_admin', false)
            ->assertJsonPath('onboarding_completed', false)
            ->assertJsonStructure(['access_token', 'token_type', 'expires_at', 'profile']);

        $this->assertDatabaseHas('users', [
            'email' => 'hasanarofid@gmail.com',
            'role' => 'learner',
        ]);

        $user = User::where('email', 'hasanarofid@gmail.com')->firstOrFail();
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_non_admin_google_user_gets_learner_role_and_cannot_become_superadmin(): void
    {
        $mock = Mockery::mock(GoogleIdTokenVerifier::class);
        $mock->shouldReceive('verify')
            ->once()
            ->with('valid-learner-id-token-1234567890')
            ->andReturn([
                'sub' => 'google-sub-learner-001',
                'email' => 'learner.user@gmail.com',
                'name' => 'Alex Morgan',
                'picture' => null,
                'email_verified' => true,
            ]);

        $this->app->instance(GoogleIdTokenVerifier::class, $mock);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'valid-learner-id-token-1234567890',
            'platform' => 'android',
        ]);

        $response->assertOk()
            ->assertJsonPath('user.role', 'learner')
            ->assertJsonPath('user.is_admin', false);

        $user = User::where('email', 'learner.user@gmail.com')->firstOrFail();
        $this->assertFalse($user->isSuperAdmin());
    }

    public function test_invalid_google_token_is_rejected(): void
    {
        $mock = Mockery::mock(GoogleIdTokenVerifier::class);
        $mock->shouldReceive('verify')
            ->once()
            ->andThrow(new \RuntimeException('Invalid token'));

        $this->app->instance(GoogleIdTokenVerifier::class, $mock);

        $response = $this->postJson('/api/v1/auth/google', [
            'id_token' => 'invalid-google-id-token-1234567890',
            'platform' => 'android',
        ]);

        $response->assertStatus(401)
            ->assertJsonPath('success', false);
    }

    public function test_authenticated_learner_can_complete_onboarding_and_update_profile(): void
    {
        $user = User::create([
            'name' => 'Alex Morgan',
            'email' => 'alex.morgan@gmail.com',
            'role' => 'learner',
            'tenant_id' => null,
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('test-device', ['mobile:english-coach'])->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/english-coach/onboarding/complete', [
                'english_level' => 'intermediate',
                'daily_target_minutes' => 30,
                'learning_goal' => 'client_meetings',
                'feedback_language' => 'en',
            ])
            ->assertOk()
            ->assertJsonPath('onboarding_completed', true)
            ->assertJsonPath('profile.english_level', 'intermediate')
            ->assertJsonPath('profile.learning_goal', 'client_meetings')
            ->assertJsonPath('profile.feedback_language', 'en')
            ->assertJsonPath('profile.daily_target_minutes', 30);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/english-coach/profile', [
                'preferred_accent' => 'British English',
                'english_level' => 'upper_intermediate',
            ])
            ->assertOk()
            ->assertJsonPath('profile.preferred_accent', 'British English');

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('onboarding_completed', true)
            ->assertJsonPath('profile.english_level', 'upper_intermediate')
            ->assertJsonPath('profile.learning_goal', 'client_meetings');

        $this->postJson('/api/v1/english-coach/onboarding/complete', [
            'english_level' => 'elementary',
            'learning_goal' => null,
            'daily_target_minutes' => null,
            'feedback_language' => null,
        ])->assertUnprocessable()->assertJsonValidationErrors(['learning_goal', 'daily_target_minutes', 'feedback_language']);
    }

    public function test_logout_revokes_current_sanctum_token(): void
    {
        $user = User::create([
            'name' => 'Test Learner',
            'email' => 'logout.test@gmail.com',
            'role' => 'learner',
            'tenant_id' => null,
        ]);

        $token = $user->createToken('mobile-test')->plainTextToken;
        $otherToken = $user->createToken('other-device')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertNull(PersonalAccessToken::findToken($token));
        $this->assertNotNull(PersonalAccessToken::findToken($otherToken));
    }

    public function test_google_login_rejects_unlinked_existing_email_but_returns_linked_user_by_subject(): void
    {
        $user = User::factory()->create(['email' => 'Existing@example.com', 'role' => 'superadmin']);
        $verifier = Mockery::mock(GoogleIdTokenVerifier::class);
        $verifier->shouldReceive('verify')->twice()->andReturn([
            'sub' => 'existing-google-sub',
            'email' => 'existing@example.com',
            'name' => 'Existing User',
            'picture' => null,
            'email_verified' => true,
        ]);
        $this->app->instance(GoogleIdTokenVerifier::class, $verifier);
        $payload = ['id_token' => 'existing-user-id-token-1234567890'];

        $this->postJson('/api/v1/auth/google', $payload)->assertConflict();
        $this->assertDatabaseCount('user_social_accounts', 0);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        UserSocialAccount::create([
            'user_id' => $user->id,
            'provider' => 'google',
            'provider_subject' => 'existing-google-sub',
        ]);

        $response = $this->postJson('/api/v1/auth/google', $payload)
            ->assertOk()->assertJsonPath('user.id', $user->id)->assertJsonPath('user.role', 'superadmin');
        $token = PersonalAccessToken::findToken($response->json('access_token'));
        $this->assertTrue($token->expires_at->isFuture());
        $this->withToken($response->json('access_token'))->postJson('/api/v1/products')->assertForbidden();
    }

    public function test_expired_app_token_cannot_restore_session(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('expired', ['mobile:english-coach'], now()->subMinute());

        $this->withToken($token->plainTextToken)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_real_google_verifier_rejects_bad_claims_and_signature(): void
    {
        config(['services.google.allowed_client_ids' => ['synbarra-test-client']]);
        $signingKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $publicKey = openssl_pkey_get_details($signingKey)['key'];
        Http::preventStrayRequests();
        Http::fake(['https://www.googleapis.com/oauth2/v1/certs' => Http::response(['test-key' => $publicKey], 200, ['Cache-Control' => 'public, max-age=300'])]);

        $encode = static fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $claims = [
            'iss' => 'https://accounts.google.com', 'aud' => 'synbarra-test-client',
            'exp' => time() + 3600, 'sub' => 'signed-google-sub',
            'email' => 'signed-user@example.com', 'email_verified' => true,
        ];
        $makeToken = static function (array $claims, bool $validSignature = true) use ($encode, $signingKey): string {
            $input = $encode(json_encode(['alg' => 'RS256', 'kid' => 'test-key'])).'.'.$encode(json_encode($claims));
            openssl_sign($input, $signature, $signingKey, OPENSSL_ALGO_SHA256);

            return $input.'.'.$encode($validSignature ? $signature : 'bad signature');
        };

        foreach ([
            $makeToken(array_replace($claims, ['iss' => 'https://example.com'])),
            $makeToken(array_replace($claims, ['aud' => 'wrong-client'])),
            $makeToken(array_replace($claims, ['exp' => time() - 60])),
            $makeToken(array_replace($claims, ['email_verified' => false])),
            $makeToken($claims, false),
            'malformed-google-id-token-12345',
        ] as $invalidToken) {
            $this->postJson('/api/v1/auth/google', ['id_token' => $invalidToken])->assertUnauthorized();
        }

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson('/api/v1/auth/google', ['id_token' => $makeToken($claims)])
            ->assertOk()->assertJsonPath('user.email', $claims['email']);
        Http::assertSentCount(1);
    }
}
