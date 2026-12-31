<?php

namespace App\Services\Growth;

use App\Models\Growth\DailyPlan;
use App\Models\Growth\DailyPlanItem;
use App\Models\Growth\HabitLog;
use App\Models\Growth\ProgressLog;
use App\Models\Growth\Task;
use App\Models\Growth\UserReminder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DailyExecution
{
    public function plan(int $userId, string $date): DailyPlan
    {
        return DailyPlan::firstOrCreate(['user_id' => $userId, 'plan_date' => $date]);
    }

    public function slot(DailyPlan $plan, bool $mit, ?int $exclude = null): ?int
    {
        if (! $mit) return null;
        $used = $plan->items()->when($exclude, fn ($q) => $q->where('id', '!=', $exclude))->pluck('mit_slot')->all();
        foreach ([1, 2, 3] as $slot) {
            if (! in_array($slot, $used)) return $slot;
        }
        throw ValidationException::withMessages(['mit' => 'Maksimal 3 prioritas utama per hari.']);
    }

    public function attach(DailyPlan $plan, Task $task, bool $mit, int $estimate, string $priority): DailyPlanItem
    {
        if ($plan->items()->where('task_id', $task->id)->exists()) {
            throw ValidationException::withMessages(['task_id' => 'Tugas sudah ada di tanggal ini.']);
        }
        if ($task->planItems()->whereNull('rescheduled_to')->exists()) {
            throw ValidationException::withMessages(['task_id' => 'Tugas sudah dijadwalkan. Gunakan jadwal ulang.']);
        }
        return $plan->items()->create([
            'task_id' => $task->id, 'title' => $task->title, 'priority' => $priority,
            'estimated_duration' => $estimate, 'mit_slot' => $this->slot($plan, $mit),
            'completed_at' => $task->completion_date, 'actual_duration' => $task->planItems()->exists() ? null : $task->actual_duration,
        ]);
    }

    public function syncTask(Task $task): void
    {
        $item = $task->planItems()->whereNull('rescheduled_to')->latest('id')->first();
        if ($item) {
            $item->update(['completed_at' => $task->completion_date, 'actual_duration' => $task->actual_duration,
                'title' => $task->title, 'priority' => $task->priority, 'estimated_duration' => $task->estimated_duration ?? $item->estimated_duration]);
        }
    }

    public function score(int $planned, int $completed): array
    {
        return ['planned' => $planned, 'completed' => $completed, 'incomplete' => $planned - $completed,
            'rate' => $planned ? round(100 * $completed / $planned, 1) : 0];
    }

    public function week(int $userId, Carbon $start): array
    {
        $zone = UserReminder::timezoneFor($userId);
        $from = $start->copy()->startOfWeek();
        $end = $from->copy()->addDays(6);
        $today = Carbon::today($zone)->toDateString();
        $plans = DailyPlan::where('user_id', $userId)->whereBetween('plan_date', [$from->toDateString(), $end->toDateString()])
            ->with('items.task.goal.mandalaArea')->get()->keyBy('plan_date');
        $days = [];
        $missed = $minutes = $completed = $planned = 0;
        $next = [];
        foreach ($from->daysUntil($end) as $day) {
            $date = $day->toDateString();
            $items = $plans->get($date)?->items ?? collect();
            $done = $items->whereNotNull('completed_at')->count();
            $days[] = ['date' => $date] + $this->score($items->count(), $done);
            if ($date > $today) continue;
            $planned += $items->count();
            $completed += $done;
            if ($date < $today) $missed += $items->count() - $done;
            foreach ($items as $item) {
                if (! $item->completed_at && ! $item->rescheduled_to && $item->mit_slot) $next[$item->task_id] = $item->title;
            }
        }
        $upcoming = DailyPlan::where('user_id', $userId)->whereBetween('plan_date', [$end->copy()->addDay()->toDateString(), $end->copy()->addWeek()->toDateString()])
            ->orderBy('plan_date')->with(['items' => fn ($q) => $q->whereNotNull('mit_slot')->whereNull('rescheduled_to')->orderBy('mit_slot')])->get();
        $priorities = $upcoming->flatMap(fn ($plan) => $plan->items->pluck('title'))->unique()->values()->all();
        $habitMinutes = HabitLog::where('user_id', $userId)->where('status', 'completed')
            ->whereBetween('log_date', [$from->toDateString(), min($today, $end->toDateString())])
            ->whereHas('habit', fn ($q) => $q->where('user_id', $userId)->where(fn ($q) => $q->where('name', 'like', '%English%')
                ->orWhereHas('mandalaArea', fn ($q) => $q->where('slug', 'english-mastery'))))->get()->groupBy(fn ($log) => $log->log_date->toDateString());
        $practiceSeconds = DB::table('english_practices')->where('user_id', $userId)
            ->whereBetween('day', [$from->toDateString(), min($today, $end->toDateString())])
            ->selectRaw('day, SUM(seconds) as total_seconds')->groupBy('day')->pluck('total_seconds', 'day');
        foreach ($days as $day) {
            if ($day['date'] > $today) continue;
            $tasks = $plans->get($day['date'])?->items->filter(fn ($item) => $item->task?->goal?->mandalaArea?->slug === 'english-mastery')->sum('actual_duration') ?? 0;
            $minutes += max($tasks, $habitMinutes->get($day['date'])?->sum('actual_duration') ?? 0,
                intdiv((int) $practiceSeconds->get($day['date'], 0), 60));
        }
        $changes = ProgressLog::where('user_id', $userId)->whereHas('goal', fn ($q) => $q->where('user_id', $userId))
            ->where('logged_at', '>=', $from->copy()->utc())->where('logged_at', '<', $end->copy()->addDay()->utc())
            ->with('goal:id,title')->orderBy('logged_at')->orderBy('id')->get()->groupBy('goal_id')
            ->map(fn ($rows) => $rows->first()->goal->title.': '.$rows->first()->previous_percentage.'% → '.$rows->last()->new_percentage.'%')->values()->all();
        return $this->score($planned, $completed) + ['days' => $days, 'missed' => $missed, 'english_minutes' => $minutes,
            'changes' => $changes, 'next_priorities' => array_slice(array_unique([...$priorities, ...array_values($next)]), 0, 3), 'start' => $from->toDateString(), 'end' => $end->toDateString()];
    }
}