<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachProfile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        return response()->json([
            'success' => true,
            'profile' => $profile,
            'onboarding_completed' => $profile->isOnboardingCompleted(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'english_level' => 'sometimes|string|in:beginner,elementary,intermediate,upper_intermediate,advanced',
            'learning_goal' => 'sometimes|string|in:client_meetings,remote_interviews,professional_communication,daily_conversation',
            'daily_target_minutes' => 'sometimes|integer|in:10,15,20,30,45',
            'feedback_language' => 'sometimes|string|in:id,en',
            'preferred_accent' => 'sometimes|string|in:American English,British English,Australian English',
        ]);

        $profile = $this->resolveProfile($request);
        $profile->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Profil belajar berhasil diperbarui.',
            'profile' => $profile->fresh(),
            'onboarding_completed' => $profile->isOnboardingCompleted(),
        ]);
    }

    public function onboarding(Request $request): JsonResponse
    {
        $profile = $this->resolveProfile($request);

        return response()->json([
            'success' => true,
            'onboarding_completed' => $profile->isOnboardingCompleted(),
            'profile' => $profile,
        ]);
    }

    public function completeOnboarding(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'english_level' => 'required|string|in:beginner,elementary,intermediate,upper_intermediate,advanced',
            'learning_goal' => 'sometimes|required|string|in:client_meetings,remote_interviews,professional_communication,daily_conversation',
            'daily_target_minutes' => 'sometimes|required|integer|in:10,15,20,30,45',
            'feedback_language' => 'sometimes|required|string|in:id,en',
            'preferred_accent' => 'nullable|string|in:American English,British English,Australian English',
        ]);

        $profile = $this->resolveProfile($request);
        $profile->update(array_merge($validated, [
            'onboarding_completed_at' => $profile->onboarding_completed_at ?? now(),
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Onboarding berhasil diselesaikan.',
            'profile' => $profile->fresh(),
            'onboarding_completed' => true,
        ]);
    }

    private function resolveProfile(Request $request): EnglishCoachProfile
    {
        return EnglishCoachProfile::firstOrCreate(
            ['user_id' => $request->user()->id],
            [
                'english_level' => 'intermediate',
                'learning_goal' => 'professional_communication',
                'daily_target_minutes' => 20,
                'feedback_language' => 'id',
                'preferred_accent' => 'American English',
            ]
        );
    }
}
