<?php

namespace Tests\Feature;

use App\Models\EnglishCoachAssessmentItem;
use App\Models\EnglishCoachLesson;
use App\Models\User;
use Database\Seeders\EnglishCoachSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EnglishCoachStage2Test extends TestCase
{
    use RefreshDatabase;

    private function createLearnerWithToken(): array
    {
        $this->seed(EnglishCoachSeeder::class);

        $user = User::create([
            'name' => 'Reny Developer',
            'email' => 'reny.dev@gmail.com',
            'role' => 'learner',
            'tenant_id' => null,
            'email_verified_at' => now(),
        ]);

        $token = $user->createToken('test-mobile', ['mobile:english-coach'])->plainTextToken;

        return [$user, $token];
    }

    public function test_placement_assessment_computes_4_independent_skills_and_learning_path(): void
    {
        [$user, $token] = $this->createLearnerWithToken();

        $startRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/english-coach/assessments');

        $startRes->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonCount(5, 'items');

        $assessmentId = $startRes->json('assessment.id');
        $items = $startRes->json('items');

        foreach ($items as $item) {
            $reply = match ($item['module_type']) {
                'listening' => 'They want to cancel the project immediately.', // intentionally wrong -> lower listening score
                'vocabulary' => 'scope / milestone', // correct
                default => 'Hi, thank you for reaching out. Our estimated timeline is 3 weeks and cost is $2,000.',
            };

            $this->withHeader('Authorization', 'Bearer ' . $token)
                ->postJson("/api/v1/english-coach/assessments/{$assessmentId}/answers", [
                    'assessment_item_id' => $item['id'],
                    'response_text' => $reply,
                ])
                ->assertOk()
                ->assertJsonPath('success', true);
        }

        $completeRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/english-coach/assessments/{$assessmentId}/complete");

        $completeRes->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('profile.vocabulary_level', 'advanced')
            ->assertJsonCount(3, 'learning_path');

        $this->assertDatabaseHas('english_coach_assessments', [
            'id' => $assessmentId,
            'status' => 'completed',
        ]);
    }

    public function test_business_chat_curriculum_lists_12_lessons_and_evaluates_reply(): void
    {
        [$user, $token] = $this->createLearnerWithToken();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/english-coach/tracks')
            ->assertOk()
            ->assertJsonCount(5, 'tracks');

        $lessonsRes = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/english-coach/tracks/business-chat/lessons');

        $lessonsRes->assertOk()
            ->assertJsonCount(12, 'lessons');

        $firstLessonId = $lessonsRes->json('lessons.0.id');

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson("/api/v1/english-coach/lessons/{$firstLessonId}/submit-chat", [
                'response_text' => 'Hi! Thank you for reaching out. Yes, I am available for your web and mobile project.',
            ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure([
                'evaluation' => ['score', 'your_response', 'better_response', 'why_points'],
                'progress' => ['status', 'best_score', 'attempts_count'],
            ]);
    }

    public function test_dashboard_returns_4_skills_and_recommended_paths(): void
    {
        [$user, $token] = $this->createLearnerWithToken();

        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/english-coach/dashboard')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(4, 'skills')
            ->assertJsonCount(3, 'recommended_paths');
    }
}
