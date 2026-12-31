<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\DailyPlan;
use App\Models\Growth\DailyPlanItem;
use App\Models\Growth\Goal;
use App\Models\Growth\Task;
use App\Models\Growth\UserReminder;
use App\Models\User;
use App\Services\Growth\DailyExecution;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DailyExecutionController extends BaseGrowthController
{
    public function index(Request $request, DailyExecution $execution): Response
    {
        $userId = $request->user()->id;
        $zone = UserReminder::timezoneFor($userId);
        $today = Carbon::today($zone)->toDateString();
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? $today;
        $plan = DailyPlan::where('user_id', $userId)->where('plan_date', $date)->with('items.task.goal:id,title')->first();
        $items = $plan?->items ?? collect();
        $goals = Goal::where('user_id', $userId)->whereNotIn('status', ['cancelled', 'completed'])->orderBy('due_date');
        $tasks = Task::where('user_id', $userId)->whereIn('status', ['pending', 'in_progress'])
            ->whereDoesntHave('planItems', fn ($q) => $q->whereNull('rescheduled_to'))
            ->orderBy('due_date')->get(['id', 'title', 'goal_id', 'priority', 'estimated_duration']);
        return Inertia::render('Admin/Growth/DailyExecution', [
            'date' => $date, 'today' => $today, 'timezone' => $zone, 'notes' => $plan?->notes, 'items' => $items,
            'score' => $execution->score($items->count(), $items->whereNotNull('completed_at')->count()),
            'week' => $execution->week($userId, Carbon::parse($date, $zone)), 'tasks' => $tasks,
            'goals' => $goals->with('mandalaArea:id,name')->get(['id', 'title', 'mandala_area_id', 'due_date']),
            'deadlines' => (clone $goals)->whereDate('due_date', '>=', $date)->limit(5)->get(['id', 'title', 'due_date']),
            'reminders' => UserReminder::where('user_id', $userId)->first()?->schedules ?? UserReminder::defaults()['schedules'],
            'types' => UserReminder::TYPES,
        ]);
    }

    public function notes(Request $request, DailyExecution $execution): RedirectResponse|JsonResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'notes' => ['nullable', 'string', 'max:5000']]);
        $execution->plan($request->user()->id, $data['date'])->update(['notes' => $data['notes'] ?? null]);
        return $request->expectsJson() ? response()->json(['success' => true]) : back()->with('success', 'Catatan harian tersimpan.');
    }

    public function store(Request $request, DailyExecution $execution): RedirectResponse|JsonResponse
    {
        $id = $request->user()->id;
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'], 'mit' => ['required', 'boolean'],
            'task_id' => ['nullable', 'integer', Rule::exists('tasks', 'id')->where('user_id', $id)->whereIn('status', ['pending', 'in_progress'])->withoutTrashed()],
            'goal_id' => ['nullable', 'integer', 'required_without:task_id', 'prohibits:task_id', Rule::exists('goals', 'id')->where('user_id', $id)->whereNotIn('status', ['completed', 'cancelled'])->withoutTrashed()],
            'title' => ['nullable', 'required_without:task_id', 'string', 'max:255'],
            'priority' => ['required', 'in:low,medium,high,critical'], 'estimated_duration' => ['required', 'integer', 'between:1,1440'],
        ]);
        DB::transaction(function () use ($id, $data, $execution) {
            User::lockForUpdate()->findOrFail($id);
            $plan = $execution->plan($id, $data['date']);
            $task = isset($data['task_id']) ? Task::where('user_id', $id)->lockForUpdate()->findOrFail($data['task_id']) : Task::create([
                'user_id' => $id, 'goal_id' => $data['goal_id'], 'title' => $data['title'], 'status' => 'pending',
                'start_date' => $data['date'], 'priority' => $data['priority'], 'estimated_duration' => $data['estimated_duration'],
            ]);
            if (! in_array($task->status, ['pending', 'in_progress']) || ($data['mit'] && (! $task->goal || $task->goal->user_id !== $id))) {
                throw ValidationException::withMessages(['task_id' => 'Pilih tugas aktif. Prioritas utama harus terhubung ke goal.']);
            }
            $task->update(['priority' => $data['priority'], 'estimated_duration' => $data['estimated_duration']]);
            $execution->attach($plan, $task, $data['mit'], $data['estimated_duration'], $data['priority']);
        });
        return $request->expectsJson() ? response()->json(['success' => true]) : back();
    }

    public function checkIn(Request $request, DailyPlanItem $item, DailyExecution $execution, GrowthProgressService $progress): RedirectResponse|JsonResponse
    {
        $this->authorizeOwnership($item->plan);
        $data = $request->validate([
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'goal_id' => ['sometimes', 'nullable', 'integer', Rule::exists('goals', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'completed' => ['required', 'boolean'], 'actual_duration' => ['nullable', 'integer', 'between:0,1440'],
            'notes' => ['nullable', 'string', 'max:2000'], 'obstacles' => ['nullable', 'string', 'max:2000'],
            'mit' => ['required', 'boolean'], 'priority' => ['required', 'in:low,medium,high,critical'],
            'estimated_duration' => ['required', 'integer', 'between:1,1440'],
            'reschedule' => ['nullable', 'date_format:Y-m-d', 'after:'.$item->plan->plan_date],
        ]);
        DB::transaction(function () use ($item, $data, $execution, $progress) {
            $id = $item->plan->user_id;
            User::lockForUpdate()->findOrFail($id);
            $item = DailyPlanItem::lockForUpdate()->findOrFail($item->id);
            $task = Task::where('user_id', $id)->lockForUpdate()->findOrFail($item->task_id);
            $goalId = array_key_exists('goal_id', $data) ? $data['goal_id'] : $task->goal_id;
            if ($item->rescheduled_to || $task->status === 'cancelled' || ($data['mit'] && ! $goalId)) {
                throw ValidationException::withMessages(['item' => 'Tugas tidak dapat diubah atau belum terhubung ke goal.']);
            }
            $previousGoal = $task->goal;
            if ($goalId != $task->goal_id) {
                if ($task->milestone_id || $task->planItems()->whereNotNull('rescheduled_to')->exists()) {
                    throw ValidationException::withMessages(['goal_id' => 'Goal tidak dapat diganti untuk tugas dengan milestone atau riwayat penjadwalan ulang.']);
                }
                if ($goalId && ! Goal::where('user_id', $id)->whereNotIn('status', ['completed', 'cancelled'])->whereKey($goalId)->exists()) {
                    throw ValidationException::withMessages(['goal_id' => 'Pilih goal aktif.']);
                }
            }
            if ($data['completed'] && $item->plan->plan_date > Carbon::today(UserReminder::timezoneFor($id))->toDateString()) {
                throw ValidationException::withMessages(['completed' => 'Tugas untuk tanggal mendatang belum bisa diselesaikan.']);
            }
            if (isset($data['reschedule']) && ($data['completed'] || $item->completed_at)) {
                throw ValidationException::withMessages(['reschedule' => 'Tugas selesai tidak dapat dijadwalkan ulang.']);
            }
            $title = $data['title'] ?? $task->title;
            $item->update([
                'title' => $title,
                'mit_slot' => $execution->slot($item->plan, $data['mit'], $item->id), 'priority' => $data['priority'],
                'estimated_duration' => $data['estimated_duration'], 'notes' => $data['notes'] ?? null,
                'obstacles' => $data['obstacles'] ?? null, 'actual_duration' => $data['actual_duration'] ?? null,
                'completed_at' => $data['completed'] ? ($item->completed_at ?? now()) : null,
                'rescheduled_to' => $data['reschedule'] ?? null,
            ]);
            $task->update(['title' => $title, 'goal_id' => $goalId,
                'status' => $data['completed'] ? 'completed' : ($task->status === 'completed' ? 'pending' : $task->status),
                'priority' => $data['priority'], 'estimated_duration' => $data['estimated_duration'],
                'completion_date' => $item->completed_at, 'actual_duration' => $item->actual_duration,
                'start_date' => $data['reschedule'] ?? $task->start_date]);
            if ($task->wasChanged('goal_id')) {
                if ($previousGoal) $progress->syncAutomaticProgress($previousGoal);
                $task->unsetRelation('goal');
            }
            if ($task->wasChanged(['status', 'goal_id']) && $task->goal) $progress->syncAutomaticProgress($task->goal);
            if (isset($data['reschedule'])) {
                $execution->attach($execution->plan($id, $data['reschedule']), $task, $data['mit'], $data['estimated_duration'], $data['priority']);
            }
        });
        return $request->expectsJson() ? response()->json(['success' => true]) : back();
    }
}