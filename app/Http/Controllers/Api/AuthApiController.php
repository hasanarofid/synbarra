<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachProfile;
use App\Models\User;
use App\Models\UserSocialAccount;
use App\Services\EnglishCoach\GoogleIdTokenVerifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthApiController extends Controller
{
    /**
     * User login for API/Dashboard.
     */
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'email' => 'required|email',
            'password' => 'required',
            'device_name' => 'nullable|string|max:100',
        ]);

        $user = User::where('email', $request->email)->first();

        if (! $user || ! $user->password || ! Hash::check($request->password, $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Kredensial yang diberikan tidak cocok dengan data kami.'],
            ]);
        }

        $deviceName = $request->input('device_name', 'api-client');
        $token = $user->createToken($deviceName)->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
            'tenant' => $user->tenant,
        ]);
    }

    /**
     * Authenticate mobile user using a verified Google ID token.
     */
    public function googleLogin(Request $request, GoogleIdTokenVerifier $verifier): JsonResponse
    {
        $validated = $request->validate([
            'id_token' => 'required|string|min:20',
            'platform' => 'nullable|string|in:android,ios,web',
            'device_name' => 'nullable|string|max:100',
        ]);

        try {
            $google = $verifier->verify($validated['id_token']);
        } catch (Throwable $e) {
            Log::warning('Google mobile auth rejected', [
                'reason' => $e->getMessage(),
                'platform' => $validated['platform'] ?? 'unknown',
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Verifikasi akun Google gagal. Silakan coba lagi.',
            ], 401);
        }

        $superadminEmails = config('services.google.superadmin_emails', []);
        $isDesignatedAdmin = in_array($google['email'], $superadminEmails, true);

        $user = DB::transaction(function () use ($google, $isDesignatedAdmin) {
            $social = UserSocialAccount::where('provider', 'google')
                ->where('provider_subject', $google['sub'])
                ->first();

            if ($social) {
                $user = $social->user;
                $social->update([
                    'email' => $google['email'],
                    'avatar_url' => $google['picture'],
                    'last_login_at' => now(),
                ]);
            } else {
                $user = User::where('email', $google['email'])->first();

                if (! $user) {
                    $user = User::create([
                        'name' => $google['name'],
                        'email' => $google['email'],
                        'avatar' => $google['picture'],
                        'password' => null,
                        'role' => $isDesignatedAdmin ? 'superadmin' : 'learner',
                        'tenant_id' => null,
                        'email_verified_at' => now(),
                    ]);
                }

                UserSocialAccount::create([
                    'user_id' => $user->id,
                    'provider' => 'google',
                    'provider_subject' => $google['sub'],
                    'email' => $google['email'],
                    'avatar_url' => $google['picture'],
                    'last_login_at' => now(),
                ]);
            }

            // Ensure designated admin email always gets superadmin role; all other mobile users stay non-admin
            $updates = [];
            if ($isDesignatedAdmin && $user->role !== 'superadmin') {
                $updates['role'] = 'superadmin';
            }
            if (! $user->avatar && $google['picture']) {
                $updates['avatar'] = $google['picture'];
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if (! empty($updates)) {
                $user->update($updates);
            }

            return $user->fresh();
        });

        $profile = EnglishCoachProfile::firstOrCreate(
            ['user_id' => $user->id],
            [
                'english_level' => 'intermediate',
                'learning_goal' => 'professional_communication',
                'daily_target_minutes' => 20,
                'feedback_language' => 'id',
                'preferred_accent' => 'American English',
            ]
        );

        $deviceName = $validated['device_name'] ?? ('synbarra-speak-' . ($validated['platform'] ?? 'mobile'));
        $token = $user->createToken($deviceName, ['mobile:english-coach'])->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Login Google berhasil.',
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $this->formatUser($user),
            'profile' => $profile,
            'onboarding_completed' => $profile->isOnboardingCompleted(),
        ]);
    }

    /**
     * Revoke the active Sanctum token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Get authenticated user profile.
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->englishCoachProfile;

        return response()->json([
            'success' => true,
            'user' => $this->formatUser($user),
            'tenant' => $user->tenant,
            'profile' => $profile,
            'onboarding_completed' => $profile?->isOnboardingCompleted() ?? false,
        ]);
    }

    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => $user->avatar,
            'role' => $user->role,
            'is_admin' => $user->isSuperAdmin(),
            'tenant_id' => $user->tenant_id,
        ];
    }
}
