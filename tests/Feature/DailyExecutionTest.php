<?php

namespace Tests\Feature;

use App\Models\Growth\DailyPlanItem;
use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\NotificationLog;
use App\Models\Growth\Review;
use App\Models\Growth\Task;
use App\Models\Growth\UserReminder;
use App\Models\User;
use Database\Seeders\HasanMandala2027Seeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DailyExecutionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private array $data;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-01-04 01:00:00', 'UTC'));
        $this->owner = User::factory()->create(['email' => 'admin@synbarra.com']);
        $this->actingAs($this->owner);
        $this->seed(HasanMandala2027Seeder::class);
        $this->data = ['date' => '2027-01-04', 'mit' => true, 'priority' => 'high', 'estimated_duration' => 30];
    }

    public function test_daily_plan_limits_and_task_ownership(): void
    {
        $goal = Goal::firstOrFail();
        $task = Task::create(['user_id' => $this->owner->id, 'title' => 'Existing', 'goal_id' => $goal->id]);
        $url = route('admin.growth.daily.store');
        $this->put(route('admin.growth.daily.notes'), $this->data + ['notes' => 'Fokus'])->assertSessionHasNoErrors();
        $this->post($url, $this->data + ['task_id' => $task->id])->assertSessionHasNoErrors();
        $this->post($url, $this->data + ['task_id' => $task->id])->assertSessionHasErrors('task_id');
        foreach (['A', 'B'] as $title) {
            $this->post($url, $this->data + ['goal_id' => $goal->id, 'title' => $title])->assertSessionHasNoErrors();
        }
        $this->post($url, $this->data + ['goal_id' => $goal->id, 'title' => 'C'])->assertSessionHasErrors('mit');
        $this->assertDatabaseCount('tasks', 3);
        $this->post($url, [...$this->data, 'mit' => false, 'goal_id' => $goal->id, 'title' => 'D'])->assertSessionHasNoErrors();
        $this->get(route('admin.growth.daily'))->assertInertia(fn ($page) => $page->component('Admin/Growth/DailyExecution')
            ->where('notes', 'Fokus')->has('items', 4)->has('week.days', 7)->where('score.rate', 0)->has('deadlines', 5));
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page->has('priority_focus', 3));
        $this->patch(route('admin.growth.tasks.toggle', $task))->assertRedirect();
        $this->get(route('admin.growth.daily'))->assertInertia(fn ($page) => $page->where('score.rate', 25));
        $this->actingAs(User::factory()->create());
        $this->post($url, $this->data + ['goal_id' => $goal->id, 'title' => 'E'])->assertSessionHasErrors('goal_id');
        $this->post($url, $this->data + ['task_id' => $task->id])->assertSessionHasErrors('task_id');
        $this->patch(route('admin.growth.daily.check-in', DailyPlanItem::firstOrFail()), $this->data + ['completed' => true])->assertForbidden();
        $this->get(route('admin.growth.daily'))->assertInertia(fn ($page) => $page->has('items', 0)->where('notes', null));
    }

    public function test_check_in_can_rename_and_relink_a_priority_without_creating_another_task(): void
    {
        $task = Task::create(['user_id' => $this->owner->id, 'goal_id' => Goal::firstOrFail()->id,
            'title' => 'Kirim 5 lamaran Senior Full-Stack Remote terkurasi (LinkedIn & Wellfound)', 'status' => 'in_progress']);
        $this->post(route('admin.growth.daily.store'), [...$this->data, 'task_id' => $task->id, 'estimated_duration' => 60])->assertSessionHasNoErrors();
        $item = DailyPlanItem::firstOrFail();
        $url = route('admin.growth.daily.check-in', $item);
        $goal = Goal::where('title', 'GitHub Portfolio')->firstOrFail();
        $title = 'GitHub Portfolio – Amtech EV Case Study';
        $payload = [...$this->data, 'completed' => false, 'title' => $title, 'goal_id' => $goal->id, 'estimated_duration' => 60];
        $this->patch($url, [...$payload, 'title' => ' '])->assertSessionHasErrors('title');
        $this->patch($url, [...$payload, 'goal_id' => null])->assertSessionHasErrors('item');
        $this->patch($url, $payload)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tasks', 1);
        $this->assertDatabaseCount('daily_plan_items', 1);
        $this->assertDatabaseCount('progress_logs', 0);
        $this->assertSame('in_progress', $task->fresh()->status);
        $this->assertSame($item->mit_slot, $item->fresh()->mit_slot);
        $this->get(route('admin.growth.daily'))->assertInertia(fn ($page) => $page->where('items.0.title', $title)
            ->where('items.0.task.goal.id', $goal->id)->where('items.0.estimated_duration', 60)->where('score.rate', 0));
        $this->get(route('admin.growth.dashboard'))->assertInertia(fn ($page) => $page->where('priority_focus.0.title', $title));
        $this->get(route('admin.growth.tasks'))->assertInertia(fn ($page) => $page->where('tasks.0.title', $title));
    }

    public function test_rescheduling_keeps_history_and_weekly_review_is_editable(): void
    {
        $goal = Goal::where('title', 'Daily Listening')->firstOrFail();
        $this->post(route('admin.growth.daily.store'), $this->data + ['goal_id' => $goal->id, 'title' => 'Podcast'])->assertSessionHasNoErrors();
        $item = DailyPlanItem::firstOrFail();
        $url = route('admin.growth.daily.check-in', $item);
        $this->patch($url, $this->data + ['completed' => false, 'reschedule' => '2027-01-04'])->assertSessionHasErrors('reschedule');
        $this->patch($url, $this->data + ['completed' => false, 'reschedule' => '2027-01-05', 'obstacles' => 'Meeting'])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('tasks', 1);
        $this->assertNull($item->fresh()->completed_at);
        $this->assertSame('Meeting', $item->fresh()->obstacles);
        $this->travel(1)->day();
        $this->patch($url, $this->data + ['completed' => true])->assertSessionHasErrors('item');
        $this->patch(route('admin.growth.daily.check-in', DailyPlanItem::latest('id')->first()), $this->data + ['completed' => true, 'actual_duration' => 25, 'notes' => 'Selesai'])->assertSessionHasNoErrors();
        $this->assertSame('completed', Task::firstOrFail()->status);
        $this->assertSame(0.0, $goal->fresh()->progress_percentage);
        $this->assertDatabaseCount('progress_logs', 0);
        $habit = Habit::create(['user_id' => $this->owner->id, 'name' => 'English', 'target_duration' => 25]);
        $this->post(route('admin.growth.habits.log', $habit), ['status' => 'completed']);
        $this->post(route('admin.growth.goals.progress', $goal), ['new_percentage' => 10, 'notes' => 'Manual']);
        $this->get(route('admin.growth.reviews.weekly'))->assertInertia(fn ($page) => $page
            ->where('weekly_summary.missed', 1)->where('weekly_summary.completed', 1)->where('weekly_summary.rate', 50)
            ->where('weekly_summary.english_minutes', 25)->has('weekly_summary.changes', 1));
        $review = ['review_type' => 'weekly', 'period_start' => '2027-01-05', 'period_end' => '2027-01-05', 'period_label' => 'Week 1', 'answers' => ['next_priorities' => ['CV']]];
        $this->post(route('admin.growth.reviews.store'), $review)->assertSessionHasNoErrors();
        $saved = Review::firstOrFail();
        $this->put(route('admin.growth.reviews.update', $saved), $review + ['summary' => 'Catatan'])->assertSessionHasNoErrors();
        $this->assertSame('Catatan', $saved->fresh()->summary);
        $this->assertSame(1, $saved->fresh()->answers['execution']['missed']);
        $this->assertDatabaseCount('progress_logs', 1);
    }

    public function test_schedule_timezone_inbox_and_deduplication(): void
    {
        $settings = UserReminder::defaults();
        $settings['schedules']['english']['enabled'] = true;
        $settings['schedules']['weekly_review']['enabled'] = true;
        $this->put(route('admin.growth.reminders.update'), [...$settings, 'timezone' => 'bad'])->assertSessionHasErrors('timezone');
        $this->put(route('admin.growth.reminders.update'), $settings)->assertSessionHasNoErrors();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->assertDatabaseCount('notification_logs', 1);
        $notification = NotificationLog::firstOrFail();
        $this->assertSame('english', $notification->type);
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('unread', 1)->assertJsonPath('items.0.notify', true);
        $url = route('admin.growth.notifications.claim', $notification);
        $this->postJson($url)->assertJsonPath('claimed', true);
        $this->postJson($url)->assertJsonPath('claimed', false);
        $this->patchJson(route('admin.growth.notifications.read', $notification))->assertOk();
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('unread', 0);
        $this->travel(6)->days();
        $this->travel(11)->hours();
        $this->travel(30)->minutes();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->assertDatabaseCount('notification_logs', 2);
        $this->assertDatabaseHas('notification_logs', ['type' => 'weekly_review', 'local_date' => '2027-01-10']);
        $this->actingAs(User::factory()->create());
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('unread', 0);
        $this->postJson($url)->assertForbidden();
        $this->patchJson(route('admin.growth.notifications.read', $notification))->assertForbidden();
    }

    public function test_smart_reminders_skip_existing_plans_and_saved_reviews(): void
    {
        $this->post(route('admin.growth.daily.store'), $this->data + ['goal_id' => Goal::firstOrFail()->id, 'title' => 'CV']);
        $settings = UserReminder::defaults();
        $settings['schedules']['morning']['enabled'] = true;
        $settings['schedules']['morning']['time'] = '08:00';
        $settings['schedules']['weekly_review']['enabled'] = true;
        $settings['schedules']['weekly_review']['days'] = [1];
        $settings['schedules']['weekly_review']['time'] = '08:00';
        $this->put(route('admin.growth.reminders.update'), $settings)->assertSessionHasNoErrors();
        $this->post(route('admin.growth.reviews.store'), ['review_type' => 'weekly', 'period_start' => '2027-01-04',
            'period_end' => '2027-01-10', 'period_label' => 'Week 1', 'answers' => ['summary' => 'Selesai']])->assertSessionHasNoErrors();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->assertDatabaseCount('notification_logs', 0);
        $this->post(route('admin.growth.daily.store'), [...$this->data, 'date' => '2027-01-11', 'goal_id' => Goal::firstOrFail()->id, 'title' => 'Portfolio']);
        $this->get(route('admin.growth.reviews.weekly'))->assertInertia(fn ($page) => $page->where('weekly_summary.next_priorities.0', 'Portfolio'));
        $this->patch(route('admin.growth.daily.check-in', DailyPlanItem::latest('id')->first()), $this->data + ['completed' => true])->assertSessionHasErrors('completed');
    }

    public function test_notification_probe_runs_on_next_scheduler_tick_without_modifying_reminders(): void
    {
        $url = route('admin.growth.notifications.test');
        $this->postJson($url)->assertStatus(202)->assertJsonPath('status', 'queued');
        $this->postJson($url)->assertStatus(429);
        $this->assertDatabaseCount('notification_logs', 1);
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.type', 'test')
            ->assertJsonPath('items.0.status', 'queued')->assertJsonPath('items.0.notify', false);
        $log = NotificationLog::firstOrFail();
        $claim = route('admin.growth.notifications.claim', $log);
        $this->postJson($claim)->assertJsonPath('claimed', false);
        $this->travel(1)->minute();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.status', 'in_app')->assertJsonPath('items.0.notify', true);
        $this->postJson($claim)->assertJsonPath('claimed', true);
        $this->postJson($claim)->assertJsonPath('claimed', false);
        $this->assertDatabaseCount('user_reminders', 0);
        $this->assertDatabaseCount('progress_logs', 0);
        $this->actingAs(User::factory()->create());
        $this->getJson(route('admin.growth.notifications'))->assertJsonCount(0, 'items');
        $this->postJson($claim)->assertForbidden();
        $this->postJson($url)->assertStatus(202);
        $this->travel(7)->minutes();
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.status', 'expired');
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->assertDatabaseHas('notification_logs', ['user_id' => auth()->id(), 'push_status' => 'expired']);
    }

    public function test_notification_probe_uses_push_once_and_reports_provider_failure(): void
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $pem);
        config(['services.growth_push.public_key' => 'test', 'services.growth_push.private_key' => base64_encode($pem)]);
        $this->putJson(route('admin.growth.reminders.subscription'), ['endpoint' => 'https://fcm.googleapis.com/test'])->assertOk();
        Http::fake(['*' => Http::sequence()->push('', 201)->push('', 403)]);
        foreach (['accepted', 'failed'] as $status) {
            $this->postJson(route('admin.growth.notifications.test'))->assertStatus(202);
            $this->travel(1)->minute();
            $this->artisan('growth:reminders')->assertSuccessful();
            $this->artisan('growth:reminders')->assertSuccessful();
            $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.status', $status)
                ->assertJsonPath('items.0.notify', $status === 'failed');
        }
        Http::assertSentCount(2);
        $this->assertSame(UserReminder::defaults()['schedules'], UserReminder::firstOrFail()->schedules);
    }

    public function test_push_is_sent_once_and_expired_subscription_is_removed(): void
    {
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'prime256v1']);
        openssl_pkey_export($key, $pem);
        config(['services.growth_push.public_key' => 'test', 'services.growth_push.private_key' => base64_encode($pem)]);
        $url = route('admin.growth.reminders.subscription');
        $this->putJson($url, ['endpoint' => 'https://localhost/test'])->assertStatus(422);
        $this->putJson($url, ['endpoint' => 'https://fcm.googleapis.com/test'])->assertJsonPath('enabled', true);
        $settings = UserReminder::defaults();
        $settings['schedules']['english']['enabled'] = true;
        $this->put(route('admin.growth.reminders.update'), $settings)->assertSessionHasNoErrors();
        Http::fake(['*' => Http::sequence()->push('', 201)->push('', 410)]);
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->artisan('growth:reminders')->assertSuccessful();
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => str_starts_with($request->header('Authorization')[0], 'vapid t=') && $request->body() === '');
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.notify', false)->assertJsonPath('items.0.sound_only', true);
        $claim = route('admin.growth.notifications.claim', NotificationLog::firstOrFail());
        $this->postJson($claim)->assertJsonPath('claimed', false);
        $this->postJson($claim, ['sound_only' => true])->assertJsonPath('claimed', true);
        $this->postJson($claim, ['sound_only' => true])->assertJsonPath('claimed', false);
        $this->getJson(route('admin.growth.notifications'))->assertJsonPath('items.0.sound_only', false);
        $this->travel(1)->day();
        $this->artisan('growth:reminders')->assertSuccessful();
        $this->assertNull(UserReminder::firstOrFail()->subscription);
        $this->putJson($url, ['endpoint' => null])->assertJsonPath('enabled', false);
    }
}