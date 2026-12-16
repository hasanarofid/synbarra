<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachAssessment;
use App\Models\EnglishCoachAssessmentAnswer;
use App\Models\EnglishCoachAssessmentItem;
use App\Models\EnglishCoachProfile;
use App\Services\EnglishCoach\CoachEvaluatorService;
use App\Services\EnglishCoach\LearningPathEngine;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AssessmentController extends Controller
{
    public function start(Request $request): JsonResponse
    {
        $items = EnglishCoachAssessmentItem::where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $assessment = EnglishCoachAssessment::create([
            'user_id' => $request->user()->id,
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'assessment' => $assessment,
            'items' => $items->map(fn (EnglishCoachAssessmentItem $item) => [
                'id' => $item->id,
                'module_type' => $item->module_type,
                'title' => $item->title,
                'prompt_text' => $item->prompt_text,
                'question_text' => $item->question_text,
                'audio_url' => $item->audio_url,
                'context_role' => $item->context_role,
                'options' => $item->options,
                'sort_order' => $item->sort_order,
            ]),
        ], 201);
    }

    public function submitAnswer(
        Request $request,
        EnglishCoachAssessment $assessment,
        CoachEvaluatorService $evaluator
    ): JsonResponse {
        if ($assessment->user_id !== $request->user()->id) {
            abort(403, 'Akses assessment tidak diizinkan.');
        }

        $validated = $request->validate([
            'assessment_item_id' => 'required|exists:english_coach_assessment_items,id',
            'response_text' => 'required|string|min:1|max:3000',
        ]);

        $item = EnglishCoachAssessmentItem::findOrFail($validated['assessment_item_id']);
        $userText = trim($validated['response_text']);

        if (in_array($item->module_type, ['listening', 'vocabulary'], true) && $item->correct_answer) {
            $isCorrect = strcasecmp($userText, trim($item->correct_answer)) === 0;
            $score = $isCorrect ? 88 : 35;
            $rubric = [
                'your_response' => $userText,
                'better_response' => $item->correct_answer,
                'why_points' => $isCorrect
                    ? ['Jawaban Anda tepat dan sesuai konteks kerja.']
                    : ['Jawaban yang paling tepat adalah: "' . $item->correct_answer . '".'],
            ];
        } else {
            $eval = $evaluator->evaluateResponse(
                $item->prompt_text,
                $userText,
                $item->module_type,
                $request->user()->englishCoachProfile?->english_level ?? 'intermediate'
            );
            $score = $eval['score'];
            $rubric = [
                'your_response' => $eval['your_response'],
                'better_response' => $eval['better_response'],
                'why_points' => $eval['why_points'],
            ];
        }

        $answer = EnglishCoachAssessmentAnswer::updateOrCreate(
            [
                'assessment_id' => $assessment->id,
                'assessment_item_id' => $item->id,
            ],
            [
                'user_response_text' => $userText,
                'ai_score' => $score,
                'ai_rubric_json' => $rubric,
            ]
        );

        return response()->json([
            'success' => true,
            'answer' => $answer,
            'feedback' => $rubric,
        ]);
    }

    public function complete(
        Request $request,
        EnglishCoachAssessment $assessment,
        LearningPathEngine $pathEngine
    ): JsonResponse {
        if ($assessment->user_id !== $request->user()->id) {
            abort(403, 'Akses assessment tidak diizinkan.');
        }

        $answers = $assessment->answers()->with('item')->get();
        $scoresByModule = [];
        foreach ($answers as $ans) {
            $scoresByModule[$ans->item->module_type][] = (int) $ans->ai_score;
        }

        $avg = static fn (array $vals, int $fallback): int => count($vals) > 0
            ? (int) round(array_sum($vals) / count($vals))
            : $fallback;

        $writingScore = $avg($scoresByModule['business_chat'] ?? [], 50);
        $listeningScore = $avg(array_merge($scoresByModule['listening'] ?? [], $scoresByModule['client_meeting'] ?? []), 45);
        $speakingScore = $avg(array_merge($scoresByModule['speaking'] ?? [], $scoresByModule['client_meeting'] ?? []), 45);
        $vocabScore = $avg($scoresByModule['vocabulary'] ?? [], 55);

        $profile = EnglishCoachProfile::firstOrCreate(
            ['user_id' => $request->user()->id],
            ['daily_target_minutes' => 20, 'preferred_accent' => 'American English']
        );

        $profile->update([
            'english_level' => $pathEngine->summaryLevelFromScores($writingScore, $listeningScore, $speakingScore, $vocabScore),
            'business_writing_score' => $writingScore,
            'business_writing_level' => $pathEngine->scoreToLevel($writingScore),
            'listening_score' => $listeningScore,
            'listening_level' => $pathEngine->scoreToLevel($listeningScore),
            'speaking_score' => $speakingScore,
            'speaking_level' => $pathEngine->scoreToLevel($speakingScore),
            'vocabulary_score' => $vocabScore,
            'vocabulary_level' => $pathEngine->scoreToLevel($vocabScore),
            'onboarding_completed_at' => $profile->onboarding_completed_at ?? now(),
            'last_assessed_at' => now(),
        ]);

        $paths = $pathEngine->recomputeForUser($request->user(), $profile->fresh());

        $summary = [
            'skills' => [
                'business_writing' => ['score' => $writingScore, 'level' => $profile->business_writing_level],
                'listening' => ['score' => $listeningScore, 'level' => $profile->listening_level],
                'speaking' => ['score' => $speakingScore, 'level' => $profile->speaking_level],
                'vocabulary' => ['score' => $vocabScore, 'level' => $profile->vocabulary_level],
            ],
            'priorities' => $paths->map(fn ($p) => [
                'rank' => $p->priority_rank,
                'focus_skill' => $p->focus_skill,
                'track_title' => $p->track?->title,
                'reason' => $p->reason_text,
            ])->values(),
        ];

        $assessment->update([
            'status' => 'completed',
            'completed_at' => now(),
            'summary_json' => $summary,
        ]);

        return response()->json([
            'success' => true,
            'assessment' => $assessment->fresh(),
            'profile' => $profile->fresh(),
            'learning_path' => $paths,
        ]);
    }

    public function latest(Request $request): JsonResponse
    {
        $assessment = EnglishCoachAssessment::where('user_id', $request->user()->id)
            ->where('status', 'completed')
            ->latest('completed_at')
            ->first();

        return response()->json([
            'success' => true,
            'assessment' => $assessment,
        ]);
    }
}
