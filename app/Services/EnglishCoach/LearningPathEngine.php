<?php

namespace App\Services\EnglishCoach;

use App\Models\EnglishCoachLearningPath;
use App\Models\EnglishCoachLesson;
use App\Models\EnglishCoachProfile;
use App\Models\EnglishCoachTrack;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class LearningPathEngine
{
    public function scoreToLevel(int $score): string
    {
        if ($score >= 80) {
            return 'advanced';
        }
        if ($score >= 60) {
            return 'intermediate';
        }
        if ($score >= 40) {
            return 'elementary';
        }

        return 'beginner';
    }

    public function summaryLevelFromScores(int $writing, int $listening, int $speaking, int $vocab): string
    {
        $avg = (int) round(($writing + $listening + $speaking + $vocab) / 4);
        if ($avg >= 78) {
            return 'advanced';
        }
        if ($avg >= 55) {
            return 'intermediate';
        }

        return 'beginner';
    }

    /**
     * Recompute top-3 personalized learning paths from the user's 4 independent skill scores.
     *
     * @return Collection<int, EnglishCoachLearningPath>
     */
    public function recomputeForUser(User $user, EnglishCoachProfile $profile): Collection
    {
        $skills = [
            'listening' => (int) ($profile->listening_score ?? 45),
            'speaking' => (int) ($profile->speaking_score ?? 45),
            'business_writing' => (int) ($profile->business_writing_score ?? 50),
            'vocabulary' => (int) ($profile->vocabulary_score ?? 50),
        ];

        asort($skills); // Lowest skill score first

        $skillToTrackSlug = [
            'business_writing' => 'business-chat',
            'listening' => 'listening-skills',
            'speaking' => 'speaking-skills',
            'vocabulary' => 'client-communication',
        ];

        $reasonTemplates = [
            'business_writing' => 'Business Writing (%d/100) perlu diperkuat agar balasan chat & proposal client lebih meyakinkan.',
            'listening' => 'Listening (%d/100) menjadi prioritas #1 agar Anda lebih mudah menangkap instruksi saat meeting.',
            'speaking' => 'Speaking (%d/100) perlu latihan aktif agar respons verbal Anda terdengar lebih natural dan percaya diri.',
            'vocabulary' => 'Professional Vocabulary (%d/100) membantu Anda menguasai istilah proyek seperti scope, deadline, dan milestone.',
        ];

        $tracks = EnglishCoachTrack::where('is_published', true)->get()->keyBy('slug');

        return DB::transaction(function () use ($user, $skills, $skillToTrackSlug, $reasonTemplates, $tracks) {
            EnglishCoachLearningPath::where('user_id', $user->id)
                ->where('status', 'active')
                ->delete();

            $created = collect();
            $rank = 1;

            foreach ($skills as $skillKey => $score) {
                if ($rank > 3) {
                    break;
                }

                $slug = $skillToTrackSlug[$skillKey] ?? 'business-chat';
                $track = $tracks->get($slug) ?? $tracks->first();
                if (! $track) {
                    continue;
                }

                $nextLesson = EnglishCoachLesson::where('track_id', $track->id)
                    ->where('status', 'published')
                    ->orderBy('lesson_number')
                    ->first();

                $item = EnglishCoachLearningPath::create([
                    'user_id' => $user->id,
                    'priority_rank' => $rank,
                    'focus_skill' => $skillKey,
                    'track_id' => $track->id,
                    'recommended_lesson_id' => $nextLesson?->id,
                    'reason_text' => sprintf($reasonTemplates[$skillKey], $score),
                    'status' => 'active',
                ]);

                $item->load(['track', 'lesson']);
                $created->push($item);
                $rank++;
            }

            return $created;
        });
    }
}
