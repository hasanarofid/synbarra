<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachLesson;
use App\Models\EnglishCoachLessonProgress;
use App\Models\EnglishCoachTrack;
use App\Services\EnglishCoach\CoachEvaluatorService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CurriculumController extends Controller
{
    public function tracks(Request $request): JsonResponse
    {
        $userId = $request->user()->id;

        $tracks = EnglishCoachTrack::where('is_published', true)
            ->withCount(['lessons' => fn ($q) => $q->where('status', 'published')])
            ->orderBy('sort_order')
            ->get()
            ->map(function (EnglishCoachTrack $track) use ($userId) {
                $completedCount = EnglishCoachLessonProgress::where('user_id', $userId)
                    ->where('status', 'completed')
                    ->whereHas('lesson', fn ($q) => $q->where('track_id', $track->id))
                    ->count();

                return [
                    'id' => $track->id,
                    'code' => $track->code,
                    'slug' => $track->slug,
                    'title' => $track->title,
                    'subtitle' => $track->subtitle,
                    'target_skill' => $track->target_skill,
                    'total_lessons' => $track->lessons_count,
                    'completed_lessons' => $completedCount,
                ];
            });

        return response()->json([
            'success' => true,
            'tracks' => $tracks,
        ]);
    }

    public function trackLessons(Request $request, string $slug): JsonResponse
    {
        $track = EnglishCoachTrack::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $userId = $request->user()->id;

        $lessons = EnglishCoachLesson::where('track_id', $track->id)
            ->where('status', 'published')
            ->orderBy('lesson_number')
            ->get()
            ->map(function (EnglishCoachLesson $lesson) use ($userId) {
                $progress = EnglishCoachLessonProgress::where('user_id', $userId)
                    ->where('lesson_id', $lesson->id)
                    ->first();

                return [
                    'id' => $lesson->id,
                    'lesson_number' => $lesson->lesson_number,
                    'slug' => $lesson->slug,
                    'title' => $lesson->title,
                    'difficulty' => $lesson->difficulty,
                    'lesson_type' => $lesson->lesson_type,
                    'estimated_minutes' => $lesson->estimated_minutes,
                    'situation_brief' => $lesson->situation_brief,
                    'client_prompt_text' => $lesson->client_prompt_text,
                    'key_phrases' => $lesson->key_phrases_json ?? [],
                    'progress' => [
                        'status' => $progress?->status ?? 'not_started',
                        'best_score' => $progress?->best_score,
                        'attempts_count' => $progress?->attempts_count ?? 0,
                    ],
                ];
            });

        return response()->json([
            'success' => true,
            'track' => $track,
            'lessons' => $lessons,
        ]);
    }

    public function showLesson(Request $request, EnglishCoachLesson $lesson): JsonResponse
    {
        $progress = EnglishCoachLessonProgress::where('user_id', $request->user()->id)
            ->where('lesson_id', $lesson->id)
            ->first();

        return response()->json([
            'success' => true,
            'lesson' => $lesson->load('track'),
            'progress' => $progress,
        ]);
    }

    public function submitChat(
        Request $request,
        EnglishCoachLesson $lesson,
        CoachEvaluatorService $evaluator
    ): JsonResponse {
        $validated = $request->validate([
            'response_text' => 'required|string|min:4|max:2000',
        ]);

        $user = $request->user();
        $level = $user->englishCoachProfile?->business_writing_level
            ?? $user->englishCoachProfile?->english_level
            ?? 'intermediate';

        $eval = $evaluator->evaluateResponse(
            $lesson->client_prompt_text,
            $validated['response_text'],
            $lesson->lesson_type,
            $level
        );

        $existing = EnglishCoachLessonProgress::firstOrNew([
            'user_id' => $user->id,
            'lesson_id' => $lesson->id,
        ]);

        $bestScore = max((int) ($existing->best_score ?? 0), $eval['score']);

        $existing->fill([
            'status' => $eval['score'] >= 50 ? 'completed' : 'in_progress',
            'best_score' => $bestScore,
            'attempts_count' => ((int) $existing->attempts_count) + 1,
            'last_response_text' => $eval['your_response'],
            'last_better_response' => $eval['better_response'],
            'completed_at' => $eval['score'] >= 50 ? ($existing->completed_at ?? now()) : $existing->completed_at,
        ]);
        $existing->save();

        return response()->json([
            'success' => true,
            'evaluation' => $eval,
            'progress' => $existing->fresh(),
        ]);
    }
}
