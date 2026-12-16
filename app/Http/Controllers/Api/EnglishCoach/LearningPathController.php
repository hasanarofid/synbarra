<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachLearningPath;
use App\Models\EnglishCoachProfile;
use App\Services\EnglishCoach\LearningPathEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LearningPathController extends Controller
{
    public function index(Request $request, LearningPathEngine $engine): JsonResponse
    {
        $user = $request->user();
        $profile = EnglishCoachProfile::firstOrCreate(['user_id' => $user->id]);

        $paths = EnglishCoachLearningPath::with(['track', 'lesson'])
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->orderBy('priority_rank')
            ->get();

        if ($paths->isEmpty()) {
            $paths = $engine->recomputeForUser($user, $profile);
        }

        return response()->json([
            'success' => true,
            'paths' => $paths,
        ]);
    }

    public function recompute(Request $request, LearningPathEngine $engine): JsonResponse
    {
        $user = $request->user();
        $profile = EnglishCoachProfile::firstOrCreate(['user_id' => $user->id]);
        $paths = $engine->recomputeForUser($user, $profile);

        return response()->json([
            'success' => true,
            'paths' => $paths,
        ]);
    }

    public function dismiss(Request $request, EnglishCoachLearningPath $learningPath): JsonResponse
    {
        if ($learningPath->user_id !== $request->user()->id) {
            abort(403, 'Akses tidak diizinkan.');
        }

        $learningPath->update(['status' => 'dismissed']);

        return response()->json([
            'success' => true,
        ]);
    }
}
