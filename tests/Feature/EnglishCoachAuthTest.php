<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\EnglishCoach\GoogleIdTokenVerifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class EnglishCoachAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_designated_admin_google_email_gets_superadmin_role(): void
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
            ->assertJsonPath('user.role', 'superadmin')
            ->assertJsonPath('user.is_admin', true)
            ->assertJsonPath('onboarding_completed', false)
            ->assertJsonStructure(['access_token', 'token_type', 'profile']);

        $this->assertDatabaseHas('users', [
            'email' => 'hasanarofid@gmail.com',
            'role' => 'superadmin',
        ]);

        $user = User::where('email', 'hasanarofid@gmail.com')->firstOrFail();
        $this->assertTrue($user->isSuperAdmin());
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
            ])
            ->assertOk()
            ->assertJsonPath('onboarding_completed', true)
            ->assertJsonPath('profile.english_level', 'intermediate')
            ->assertJsonPath('profile.daily_target_minutes', 30);

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->putJson('/api/v1/english-coach/profile', [
                'preferred_accent' => 'British English',
            ])
            ->assertOk()
            ->assertJsonPath('profile.preferred_accent', 'British English');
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

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertDatabaseCount('personal_access_tokens', 0);
    }
}
