<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachLearningPath;
use App\Models\EnglishCoachLessonProgress;
use App\Models\EnglishCoachProfile;
use App\Models\EnglishCoachTrack;
use App\Services\EnglishCoach\LearningPathEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function index(Request $request, LearningPathEngine $engine): JsonResponse
    {
        $user = $request->user();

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

        $paths = EnglishCoachLearningPath::with(['track', 'lesson'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderBy('priority_rank')
            ->get();

        if ($paths->isEmpty() && EnglishCoachTrack::where('is_published', true)->exists()) {
            $paths = $engine->recomputeForUser($user, $profile);
        }

        $completedLessons = EnglishCoachLessonProgress::where('user_id', $user->id)
            ->where('status', 'completed')
            ->count();

        $completedMinutesToday = min(
            (int) $profile->daily_target_minutes,
            $completedLessons * 6
        );

        return response()->json([
            'success' => true,
            'profile' => $profile,
            'skills' => [
                [
                    'key' => 'business_writing',
                    'label' => 'Business Writing',
                    'score' => $profile->business_writing_score,
                    'level' => $profile->business_writing_level,
                ],
                [
                    'key' => 'listening',
                    'label' => 'Listening',
                    'score' => $profile->listening_score,
                    'level' => $profile->listening_level,
                ],
                [
                    'key' => 'speaking',
                    'label' => 'Speaking',
                    'score' => $profile->speaking_score,
                    'level' => $profile->speaking_level,
                ],
                [
                    'key' => 'vocabulary',
                    'label' => 'Professional Vocabulary',
                    'score' => $profile->vocabulary_score,
                    'level' => $profile->vocabulary_level,
                ],
            ],
            'daily_goal' => [
                'target_minutes' => (int) $profile->daily_target_minutes,
                'completed_minutes' => $completedMinutesToday,
                'completed_lessons' => $completedLessons,
            ],
            'recommended_paths' => $paths,
        ]);
    }
}
