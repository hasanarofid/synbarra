<?php

namespace Tests\Feature;

use App\Models\Growth\Goal;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\Vision;
use App\Models\User;
use App\Services\Growth\Mandala2027;
use Database\Seeders\HasanMandala2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class HasanMandala2027Test extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['email' => 'admin@synbarra.com']);
        $this->actingAs($this->owner);
    }

    public function test_seeder_populates_eight_areas_and_all_cells_are_editable(): void
    {
        $other = User::factory()->create();
        Mandala2027::apply($other->id);
        $this->seed(HasanMandala2027Seeder::class);
        $this->seed(HasanMandala2027Seeder::class);
        $this->assertDatabaseCount('goals', 64);
        $this->assertDatabaseCount('progress_logs', 0);
        $areas = MandalaArea::where('user_id', $this->owner->id)->orderBy('position')->get();
        $this->assertSame(['Global Career', 'English Mastery', 'Technical Excellence', 'Synbarra Business', 'SaaS & Product', 'Financial Freedom', 'Personal Branding', 'Health & Discipline'], $areas->pluck('name')->all());
        $this->assertSame([1, 1, 2, 1, 2, 2, 2, 2], $areas->pluck('priority')->all());
        $this->assertSame(64, Goal::distinct()->count('title'));
        $this->assertSame(64, Goal::where('status', 'not_started')->where('progress_percentage', 0)->where('current_value', 0)->count());
        $this->assertSame(64, Goal::whereNotNull('description')->whereNotNull('unit')->where('target_value', '>', 0)->whereColumn('start_date', '<=', 'due_date')->count());
        $this->assertDatabaseHas('goals', ['title' => 'Daily Listening', 'target_value' => 182.5, 'unit' => 'jam']);
        $this->assertDatabaseHas('goals', ['title' => 'Consistent Job Applications', 'start_date' => '2027-03-01']);
        $this->assertDatabaseHas('goals', ['title' => 'Revenue Tracking', 'target_value' => 250000000]);
        $this->get(route('admin.growth.mandala'))->assertInertia(fn ($page) => $page
            ->component('Admin/Growth/MandalaChart')->has('areas', 8)->has('areas.0.actions', 8)
            ->where('areas.0.actions.0.title', 'Professional English CV')->where('areas.1.actions.0.title', 'Daily Listening'));
        foreach ($areas as $area) {
            $this->assertCount(8, $area->actions);
            foreach ($area->actions as $index => $action) {
                $goal = $area->goals()->findOrFail($action['goal_id']);
                $this->assertSame($goal->title, $action['title']);
                $this->patch(route('admin.growth.mandala.actions.update', [$area, $index]), [
                    'title' => $action['title'].' 2027', 'progress' => 100, 'note' => 'Selesai',
                ])->assertRedirect()->assertSessionHasNoErrors();
                $this->assertSame('completed', $goal->fresh()->status);
                $this->assertSame($action['title'].' 2027', $goal->fresh()->title);
            }
        }
        $this->seed(HasanMandala2027Seeder::class);
        $this->assertDatabaseCount('progress_logs', 64);
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page
            ->where('overall_progress.total_goals', 64)->where('overall_progress.completed_goals', 64)
            ->where('overall_progress.percentage', 100)->where('life_areas.0.current_progress', 100));
    }

    public function test_legacy_template_and_existing_goals_survive_and_progress_is_synced_both_ways(): void
    {
        Mandala2027::apply($this->owner->id);
        $vision = Vision::firstOrFail();
        $legacy = $vision->goals()->create(['user_id' => $this->owner->id, 'title' => 'Goal lama', 'progress_percentage' => 42,
            'mandala_area_id' => $vision->mandalaAreas()->where('slug', 'personal-family')->firstOrFail()->id]);
        $this->seed(HasanMandala2027Seeder::class);
        $this->assertSame('Health & Discipline', $legacy->fresh()->mandalaArea->name);
        $this->assertSame(42.0, $legacy->fresh()->progress_percentage);
        $this->travelTo(now()->setDate(2027, 1, 16));
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page
            ->where('overall_progress.total_goals', 64)->where('overall_progress.overdue_goals', 1)
            ->where('overall_progress.completed_goals', 0)->where('overall_progress.percentage', 0));
        $goal = Goal::where('title', 'Daily Listening')->firstOrFail();
        $area = $goal->mandalaArea;
        $this->patch(route('admin.growth.mandala.actions.update', [$area, 0]), ['title' => $goal->title, 'progress' => 50, 'note' => 'Paruh pertama'])->assertRedirect();
        $this->assertSame(91.25, $goal->fresh()->current_value);
        $this->post(route('admin.growth.goals.progress', $goal), ['new_percentage' => 0, 'new_value' => 182.5, 'notes' => 'Selesai'])->assertRedirect();
        $this->assertSame(100, $area->fresh()->actions[0]['progress']);
        $this->assertSame(12.5, $area->fresh()->current_progress);
        $this->assertSame(['Paruh pertama', 'Selesai'], $goal->progressLogs()->orderBy('id')->pluck('notes')->all());
        $this->put(route('admin.growth.goals.update', $goal), [...$goal->fresh()->toArray(), 'title' => 'Listening', 'target_value' => 365])->assertSessionHasNoErrors();
        $this->assertSame(50, $area->fresh()->actions[0]['progress']);
        $this->assertSame('Listening', $area->fresh()->actions[0]['title']);
        $this->assertSame('in_progress', $goal->fresh()->status);
        $this->assertDatabaseCount('progress_logs', 3);
        $this->delete(route('admin.growth.goals.destroy', $goal))->assertSessionHasErrors('goal');
        $this->seed(HasanMandala2027Seeder::class);
        $this->assertSame(365.0, $goal->fresh()->target_value);
        $this->assertDatabaseCount('progress_logs', 3);
    }

    public function test_customized_legacy_actions_are_not_overwritten(): void
    {
        Mandala2027::apply($this->owner->id);
        $area = MandalaArea::firstOrFail();
        $this->patch(route('admin.growth.mandala.actions.update', [$area, 0]), ['title' => 'Custom', 'progress' => 30])->assertRedirect();
        try {
            $this->seed(HasanMandala2027Seeder::class);
            $this->fail('Seeder must reject edited actions.');
        } catch (RuntimeException $error) {
            $this->assertStringContainsString('sudah diedit', $error->getMessage());
        }
        $this->assertDatabaseCount('goals', 0);
        $this->assertSame(30, $area->fresh()->actions[0]['progress']);
    }
}