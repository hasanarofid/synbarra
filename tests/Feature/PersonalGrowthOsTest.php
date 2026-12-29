<?php

namespace Tests\Feature;

use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\Vision;
use App\Models\User;
use Database\Seeders\SynbarraSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonalGrowthOsTest extends TestCase
{
    use RefreshDatabase;

    public function test_deployment_seeder_preserves_existing_admin_credentials(): void
    {
        $admin = User::factory()->create(['email' => 'admin@synbarra.com']);
        $hash = $admin->password;
        $this->seed(SynbarraSeeder::class);
        $this->assertSame($hash, $admin->fresh()->password);
    }

    public function test_mandala_preview_and_template_are_private_and_idempotent(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('admin.growth.mandala'))->assertInertia(fn ($page) => $page
            ->has('preview', 8)->has('preview.0.actions', 8)->where('vision', null));
        $this->assertDatabaseCount('visions', 0);
        $this->post(route('admin.growth.mandala.template'))->assertRedirect();
        $this->assertDatabaseCount('mandala_areas', 8);
        $area = MandalaArea::where('position', 7)->firstOrFail();
        $this->assertSame('Personal & Family', $area->name);
        $this->assertSame(64, MandalaArea::all()->sum(fn ($area) => count($area->actions)));
        $url = route('admin.growth.mandala.actions.update', [$area, 0]);
        $data = ['title' => 'Waktu keluarga', 'progress' => 50, 'note' => 'Minggu pertama'];
        $this->patch($url, $data)->assertRedirect();
        $this->patch($url, [...$data, 'progress' => 101])->assertSessionHasErrors('progress');
        $this->patch(route('admin.growth.mandala.actions.update', [$area, 8]), $data)->assertNotFound();
        $this->post(route('admin.growth.mandala.template'))->assertRedirect();
        $this->assertDatabaseCount('mandala_areas', 8);
        $this->assertSame($data, $area->fresh()->actions[0]);
        $this->actingAs(User::factory()->create())->patch($url, $data)->assertForbidden();
        $this->post(route('admin.growth.mandala.areas.store'), ['vision_id' => $area->vision_id, 'position' => 1, 'name' => 'Test'])
            ->assertSessionHasErrors('vision_id');
    }

    public function test_mandala_template_moves_saas_without_losing_goals_or_habits(): void
    {
        $owner = User::factory()->create();
        $vision = Vision::create(['user_id' => $owner->id, 'year' => 2027, 'title' => 'Visi pribadi']);
        $saas = $vision->mandalaAreas()->create(['user_id' => $owner->id, 'name' => 'SaaS & Product', 'slug' => 'saas-product', 'position' => 5]);
        $goal = $saas->goals()->create(['user_id' => $owner->id, 'vision_id' => $vision->id, 'title' => 'Rilis produk', 'progress_percentage' => 30]);
        $habit = $saas->habits()->create(['user_id' => $owner->id, 'name' => 'Review produk']);
        $this->actingAs($owner)->post(route('admin.growth.mandala.template'))->assertRedirect();
        $this->assertSoftDeleted($saas);
        $business = MandalaArea::where('position', 3)->firstOrFail();
        $this->assertSame($business->id, $goal->fresh()->mandala_area_id);
        $this->assertSame($business->id, $habit->fresh()->mandala_area_id);
        $this->assertSame(30.0, $business->current_progress);
        $this->assertSame('Visi pribadi', $vision->fresh()->title);
        $this->put(route('admin.growth.mandala.areas.update', $business), ['name' => 'Bisnis', 'position' => 1])->assertSessionHasErrors('position');
        $this->put(route('admin.growth.mandala.areas.update', $business), ['name' => 'Bisnis', 'position' => 9])->assertSessionHasErrors('position');
    }

    public function test_authenticated_user_can_access_all_growth_os_pages(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $routes = [
            'admin.growth.dashboard',
            'admin.growth.mandala',
            'admin.growth.goals',
            'admin.growth.tasks',
            'admin.growth.habits',
            'admin.growth.progress',
            'admin.growth.finance',
            'admin.growth.journal',
            'admin.growth.reviews.weekly',
            'admin.growth.reviews.monthly',
            'admin.growth.reports',
            'admin.growth.settings',
        ];

        foreach ($routes as $name) {
            $this->get(route($name))->assertStatus(200);
        }
    }

    public function test_progress_updates_preserve_historical_logs_and_enforce_ownership(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $vision = Vision::create([
            'user_id' => $owner->id,
            'year' => 2027,
            'title' => 'Global Software Engineer 2027',
            'is_active' => true,
        ]);

        $area = MandalaArea::create([
            'user_id' => $owner->id,
            'vision_id' => $vision->id,
            'name' => 'English Mastery',
            'slug' => 'english-mastery',
            'position' => 1,
            'status' => 'active',
        ]);

        $this->actingAs($owner)->post(route('admin.growth.goals.store'), [
            'vision_id' => $vision->id,
            'mandala_area_id' => $area->id,
            'title' => 'English Speaking 100 Hours',
            'period_type' => 'yearly',
            'goal_type' => 'measurable',
            'progress_mode' => 'manual',
            'target_value' => 100,
            'current_value' => 10,
            'unit' => 'hours',
            'priority' => 'high',
            'status' => 'in_progress',
        ])->assertRedirect();

        $goal = Goal::firstOrFail();
        $this->assertEquals(10.0, (float) $goal->progress_percentage);

        // Second progress update appends log without overwriting baseline
        $this->actingAs($owner)->post(route('admin.growth.goals.progress', $goal), [
            'new_percentage' => 25,
            'new_value' => 25,
            'notes' => 'Completed 15 more hours',
        ])->assertRedirect();

        $this->assertDatabaseCount('progress_logs', 2);
        $this->assertEquals(25.0, (float) $goal->fresh()->progress_percentage);

        // Other user cannot modify owner's goal
        $this->actingAs($other)->post(route('admin.growth.goals.progress', $goal), [
            'new_percentage' => 99,
        ])->assertStatus(403);
    }

    public function test_habit_skip_does_not_count_as_missed(): void
    {
        $user = User::factory()->create();
        $habit = Habit::create([
            'user_id' => $user->id,
            'name' => 'English Speaking',
            'frequency' => 'daily',
            'target_count' => 1,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('admin.growth.habits.log', $habit), [
            'log_date' => now()->subDay()->toDateString(),
            'status' => 'completed',
        ])->assertRedirect();

        $this->actingAs($user)->post(route('admin.growth.habits.log', $habit), [
            'log_date' => now()->toDateString(),
            'status' => 'skipped',
        ])->assertRedirect();

        $this->assertDatabaseHas('habit_logs', [
            'habit_id' => $habit->id,
            'status' => 'skipped',
            'completed' => false,
        ]);
    }
}
