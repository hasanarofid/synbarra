<?php

namespace Tests\Feature;

use App\Models\Growth\Goal;
use App\Models\Growth\Review;
use App\Models\User;
use Database\Seeders\HasanMandala2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileMandalaTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/mandala';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2027, 1, 4)->setTime(7, 0));
        User::factory()->create(['email' => 'admin@synbarra.com']);
        $this->seed(HasanMandala2027Seeder::class);
        $login = $this->postJson('/api/v1/auth/speak', ['email' => 'admin@synbarra.com', 'password' => 'password'])->assertOk();
        $this->withToken($login->json('access_token'));
    }

    public function test_daily_tasks_share_web_data_but_do_not_increment_manual_kpi(): void
    {
        $url = self::URL;
        $this->getJson($url)->assertOk()->assertJsonCount(8, 'areas')->assertJsonCount(64, 'goals');
        $goal = Goal::firstOrFail();
        $data = ['date' => '2027-01-04', 'mit' => true, 'priority' => 'high', 'estimated_duration' => 60, 'goal_id' => $goal->id];
        foreach (['CV', 'GitHub', 'LinkedIn'] as $title) {
            $this->postJson($url.'/items', $data + ['title' => $title])->assertOk();
        }
        $this->postJson($url.'/items', $data + ['title' => 'Demo'])->assertUnprocessable()->assertJsonValidationErrors('mit');
        $item = $this->getJson($url)->json('items.0.id');
        $this->patchJson($url.'/items/'.$item, $data + ['completed' => true, 'actual_duration' => 45, 'notes' => 'CV siap'])->assertOk();
        $this->putJson($url.'/notes', $data + ['notes' => 'Fokus'])->assertOk();
        $this->getJson($url)->assertJsonPath('items.0.completed', true)->assertJsonPath('week.completed', 1)->assertJsonPath('notes', 'Fokus');
        $this->assertEquals(0, $goal->fresh()->current_value);
        $this->putJson($url.'/goals/'.$goal->id, ['value' => 1, 'notes' => 'CV siap'])->assertOk();
        $this->assertEquals(1, $goal->fresh()->current_value);
        $other = User::factory()->create();
        $this->app['auth']->forgetGuards();
        $this->withToken($other->createToken('mobile', ['mobile:mandala'])->plainTextToken);
        $this->getJson($url)->assertJsonCount(0, 'areas')->assertJsonCount(0, 'items');
        $this->patchJson($url.'/items/'.$item, $data + ['completed' => false])->assertForbidden();
        $this->putJson($url.'/goals/'.$goal->id, ['value' => 0, 'notes' => 'CV'])->assertForbidden();
    }

    public function test_reviews_preserve_snapshot_and_require_real_output(): void
    {
        $url = self::URL.'/review';
        foreach (['weekly', 'monthly'] as $type) {
            $data = ['date' => '2027-01-04', 'type' => $type];
            $this->putJson($url, $data)->assertUnprocessable();
            $this->putJson($url, $data + ['result' => 'Demo'])->assertOk();
            $this->putJson($url, $data + ['result' => 'Demo klien'])->assertOk();
        }
        $this->assertDatabaseCount('reviews', 2);
        $this->assertNotEmpty(Review::where('review_type', 'weekly')->first()->answers['execution']);
        $this->getJson(self::URL)->assertJsonPath('reviews.monthly.answers.goals_achieved', 'Demo klien');
    }

    public function test_english_only_token_cannot_access_mandala(): void
    {
        $this->withToken(User::first()->createToken('old', ['mobile:english-coach'])->plainTextToken);
        $this->getJson(self::URL)->assertForbidden();
    }
}