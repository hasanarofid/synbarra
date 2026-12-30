<?php

namespace Tests\Feature;

use App\Models\Growth\Goal;
use App\Models\User;
use Database\Seeders\HasanMandala2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class MandalaPracticeTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/english-coach/mandala';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now('Asia/Jakarta')->setDate(2027, 1, 1)->setTime(0, 30));
        User::factory()->create(['email' => 'admin@synbarra.com']);
        $this->seed(HasanMandala2027Seeder::class);
        $login = $this->postJson('/api/v1/auth/speak', ['email' => 'admin@synbarra.com', 'password' => 'password'])->assertOk();
        $this->withToken($login->json('access_token'));
    }

    private function practice(string $title, array $data): array
    {
        return ['goal_id' => Goal::where('title', $title)->firstOrFail()->id, 'day' => now('Asia/Jakarta')->toDateString(),
            'session_id' => (string) Str::uuid()] + $data;
    }

    public function test_materials_available_before_period_without_changing_progress(): void
    {
        $this->travelTo(now('Asia/Jakarta')->setDate(2026, 12, 30));
        $this->getJson(self::URL)->assertJsonPath('goals.3.enabled', false);
        foreach (['vocabulary', 'technical', 'interview', 'grammar', 'assessment'] as $key) {
            $response = $this->getJson(self::URL.'/materials/'.$key)->assertOk()
                ->assertJsonPath('key', $key)->assertJsonStructure(['items' => [['title', 'task', 'answer', 'clip']]]);
            $this->assertNotEmpty($response->json('items'));
            if ($key === 'assessment') {
                $this->assertSame(['meeting', 'release', 'interview'], array_column($response->json('items'), 'clip'));
            }
        }
        $this->getJson(self::URL.'/materials/unknown')->assertNotFound();
        $this->assertDatabaseCount('english_practices', 0);
    }

    public function test_daily_sessions_and_dashboard_updates(): void
    {
        $this->getJson(self::URL)->assertOk()->assertJsonCount(8, 'goals')->assertJsonPath('day', '2027-01-01');
        foreach (['Daily Speaking' => 1200, 'Shadowing Practice' => 900] as $title => $seconds) {
            $data = $this->practice($title, ['seconds' => $seconds / 2]);
            $this->postJson(self::URL, $data)->assertOk();
            $this->postJson(self::URL, $data)->assertOk();
            $this->assertDatabaseHas('goals', ['id' => $data['goal_id'], 'current_value' => 0]);
            $this->postJson(self::URL, $this->practice($title, ['seconds' => $seconds / 2]))->assertOk();
            $this->postJson(self::URL, $this->practice($title, ['seconds' => $seconds]))->assertOk();
            $goal = Goal::find($data['goal_id']);
            $this->assertEquals(1, $goal->current_value);
            $this->assertEquals(0.27, collect($goal->mandalaArea->actions)->firstWhere('goal_id', $goal->id)['progress']);
        }
        $this->assertDatabaseCount('progress_logs', 2);
        $this->travel(1)->day();
        $this->postJson(self::URL, $this->practice('Daily Speaking', ['seconds' => 1200]))->assertOk()->assertJsonPath('goals.1.value', 2);
    }

    public function test_listening_precision_and_manual_baseline(): void
    {
        Goal::where('title', 'Daily Listening')->update(['current_value' => 5]);
        foreach ([17, 17, 1766] as $seconds) {
            $this->postJson(self::URL, $this->practice('Daily Listening', compact('seconds')))->assertOk();
        }
        $this->getJson(self::URL)->assertJsonPath('goals.0.value', 5.5)->assertJsonPath('goals.0.seconds', 1800);
    }

    public function test_evidence_and_period_limits(): void
    {
        foreach (['Technical Conversation', 'Mock Interview', 'Grammar Improvement', 'English Assessment', 'Technical Vocabulary'] as $title) {
            $this->postJson(self::URL, $this->practice($title, []))->assertUnprocessable();
            $this->postJson(self::URL, $this->practice($title, ['note' => 'We deployed the new API.', 'term' => 'Deploy']))->assertOk();
        }
        $this->postJson(self::URL, $this->practice('Technical Vocabulary', ['note' => 'Deploy now.', 'term' => 'deploy']))->assertUnprocessable();
        $this->postJson(self::URL, $this->practice('English Assessment', ['note' => 'Test results']))->assertUnprocessable();
        $this->travel(1)->year();
        $this->postJson(self::URL, $this->practice('Daily Speaking', ['seconds' => 1200]))->assertUnprocessable();
    }

    public function test_other_account_cannot_update_owner_goals(): void
    {
        $other = User::factory()->create();
        $this->withToken($other->createToken('mobile', ['mobile:english-coach'])->plainTextToken);
        $this->getJson(self::URL)->assertJsonCount(0, 'goals');
        $this->postJson(self::URL, $this->practice('Daily Speaking', ['seconds' => 1200]))->assertNotFound();
        $this->assertDatabaseCount('english_practices', 0);
    }
}