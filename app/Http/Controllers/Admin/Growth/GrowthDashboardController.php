<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\HabitLog;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\ProgressLog;
use App\Models\Growth\Task;
use App\Models\Growth\DailyPlan;
use App\Models\Growth\UserReminder;
use App\Models\Growth\Vision;
use App\Services\Growth\PersonalFinanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrowthDashboardController extends BaseGrowthController
{
    public function index(Request $request, PersonalFinanceService $finance): Response
    {
        $user = $request->user();
        $vision = $this->resolveActiveVision($request);
        $today = Carbon::today();
        $period = $finance->month($user->id, $vision?->year);
        $weekStart = $today->copy()->startOfWeek();
        $weekEnd = $today->copy()->endOfWeek();

        $lifeAreas = $vision
            ? MandalaArea::where('user_id', $user->id)->where('vision_id', $vision->id)
                ->where('status', 'active')->orderBy('position')->get()
            : new \Illuminate\Database\Eloquent\Collection();
        $actionIds = $lifeAreas->toBase()->flatMap(fn ($area) => $area->actionGoalIds());
        $hasLinkedActions = $actionIds->isNotEmpty() || ($vision && $vision->mandalaAreas()
            ->where('user_id', $user->id)->where('status', 'inactive')->get()->contains(fn ($area) => $area->actionGoalIds()));
        $goalsQuery = Goal::where('user_id', $user->id)
            ->when($vision, fn ($q) => $q->where('vision_id', $vision->id))
            ->when($hasLinkedActions, fn ($q) => $q->whereIn('id', $actionIds))
            ->where('status', '!=', 'cancelled');

        $totalGoals = (clone $goalsQuery)->count();
        $completedGoals = (clone $goalsQuery)->where('status', 'completed')->count();
        $activeGoals = (clone $goalsQuery)->whereIn('status', ['not_started', 'in_progress', 'on_hold'])->count();
        $overdueGoals = (clone $goalsQuery)
            ->where('status', '!=', 'completed')
            ->whereNotNull('due_date')
            ->whereDate('due_date', '<', $today)
            ->count();
        $overallProgress = round((float) ((clone $goalsQuery)->avg('progress_percentage') ?? 0), 1);
        if ($completedGoals < $totalGoals) {
            $overallProgress = min(99.9, $overallProgress);
        }

        $lifeAreas->loadCount(['goals' => fn ($q) => $q->where('status', '!=', 'cancelled')
            ->when($actionIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $actionIds))]);

        $tasks = Task::where('user_id', $user->id)->when($vision, fn ($q) => $q->where(fn ($q) => $q
            ->whereIn('goal_id', (clone $goalsQuery)->select('id'))
            ->orWhere(fn ($q) => $q->whereNull('goal_id')->whereYear('due_date', $vision->year))));
        $tasksCompletedWeek = (clone $tasks)
            ->where('status', 'completed')
            ->whereBetween('completion_date', [$weekStart, $weekEnd])
            ->count();
        $tasksPending = (clone $tasks)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $activeHabits = Habit::where('user_id', $user->id)->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('start_date')->orWhereDate('start_date', '<=', $today))
            ->where(fn ($q) => $q->whereNull('end_date')->orWhereDate('end_date', '>=', $today))
            ->with(['logs' => fn ($q) => $q->whereBetween('log_date', [$weekStart->toDateString(), $today->toDateString()])])->get();
        $expectedHabitSlots = $completedSlots = 0;
        foreach ($activeHabits as $habit) {
            $days = $weekStart->daysUntil($today)->filter(fn ($day) => (! $habit->start_date || $day >= $habit->start_date)
                && ($habit->frequency !== 'weekdays' || $day->isWeekday()));
            $slots = $habit->frequency === 'weekly' ? $habit->target_count : $days->count();
            $expectedHabitSlots += $slots;
            $completedSlots += min($slots, $habit->logs->filter(fn ($log) => $log->status === 'completed'
                && ($habit->frequency !== 'weekdays' || $log->log_date->isWeekday())
                && (! $habit->start_date || $log->log_date >= $habit->start_date))->count());
        }
        $habitCompletionRate = $expectedHabitSlots ? round($completedSlots / $expectedHabitSlots * 100, 1) : 0;

        $upcomingDeadlines = (clone $goalsQuery)
            ->whereNotIn('status', ['completed', 'cancelled'])
            ->whereNotNull('due_date')
            ->orderBy('due_date')
            ->with('mandalaArea:id,name,color')
            ->take(5)
            ->get();

        $recentActivities = ProgressLog::where('user_id', $user->id)
            ->when($hasLinkedActions, fn ($q) => $q->whereIn('goal_id', $actionIds))
            ->with('goal:id,title,unit')
            ->orderByDesc('logged_at')
            ->take(6)
            ->get();

        $localDate = Carbon::today(UserReminder::timezoneFor($user->id))->toDateString();
        $daily = DailyPlan::where('user_id', $user->id)->where('plan_date', $localDate)->first();
        $priorityFocus = $daily?->items()->whereNotNull('mit_slot')->whereNull('rescheduled_to')->orderBy('mit_slot')
            ->with('task.goal:id,title')->get()->pluck('task')->filter(fn ($task) => ! $task->trashed() && $task->status !== 'cancelled')->values() ?? [];

        return Inertia::render('Admin/Growth/Dashboard', [
            'vision' => $vision,
            'visions' => Vision::where('user_id', $user->id)->orderByDesc('year')->get(['id', 'year', 'title', 'is_active']),
            'meta_info' => [
                'today' => $today->translatedFormat('l, d F Y'),
                'quarter' => 'Q' . $today->quarter . ' ' . $today->year,
            ],
            'overall_progress' => [
                'total_goals' => $totalGoals,
                'completed_goals' => $completedGoals,
                'active_goals' => $activeGoals,
                'overdue_goals' => $overdueGoals,
                'percentage' => $overallProgress,
            ],
            'life_areas' => $lifeAreas,
            'weekly_performance' => [
                'tasks_completed' => $tasksCompletedWeek,
                'tasks_pending' => $tasksPending,
                'habit_completion_rate' => $habitCompletionRate,
                'active_habits_count' => $activeHabits->count(),
            ],
            'financial_overview' => $period['metrics'] + ['month' => $period['month'], 'savings' => $period['metrics']['monthly_savings']],
            'upcoming_deadlines' => $upcomingDeadlines,
            'recent_activities' => $recentActivities,
            'priority_focus' => $priorityFocus,
        ]);
    }

    public function reports(Request $request): Response
    {
        $user = $request->user();
        $vision = $this->resolveActiveVision($request);

        $areas = $vision
            ? MandalaArea::where('user_id', $user->id)->where('vision_id', $vision->id)->where('status', 'active')->orderBy('position')->get()
            : collect();

        $actionIds = $areas->toBase()->flatMap(fn ($area) => $area->actionGoalIds());
        $goals = Goal::where('user_id', $user->id)->when($vision, fn ($q) => $q->where('vision_id', $vision->id))
            ->when($actionIds->isNotEmpty(), fn ($q) => $q->whereIn('id', $actionIds))->where('status', '!=', 'cancelled');
        $progressTimeline = ProgressLog::where('user_id', $user->id)->whereIn('goal_id', (clone $goals)->select('id'))
            ->orderBy('logged_at')
            ->with('goal:id,title')
            ->get()
            ->groupBy(fn ($log) => $log->logged_at->format('Y-m'))
            ->map(fn ($logs, $month) => [
                'month' => $month,
                'avg_progress' => round((float) $logs->avg('new_percentage'), 1),
                'updates_count' => $logs->count(),
            ])
            ->values();

        $cashflowSeries = FinancialRecord::where('user_id', $user->id)->where('is_personal', true)
            ->when($vision, fn ($q) => $q->whereYear('record_date', $vision->year))
            ->orderBy('record_date')
            ->get()
            ->groupBy(fn ($r) => $r->record_date->format('Y-m'))
            ->map(fn ($rows, $month) => [
                'month' => $month,
                'income' => (float) $rows->where('type', 'income')->sum('amount'),
                'expense' => (float) $rows->where('type', 'expense')->sum('amount'),
                'savings' => (float) $rows->whereIn('type', ['savings', 'investment'])->sum('amount'),
            ])
            ->values();

        $habitSeries = HabitLog::where('user_id', $user->id)
            ->where('log_date', '>=', Carbon::today()->subDays(13)->toDateString())
            ->orderBy('log_date')
            ->get()
            ->groupBy(fn ($l) => $l->log_date->format('Y-m-d'))
            ->map(fn ($rows, $date) => [
                'date' => $date,
                'completed' => $rows->where('status', 'completed')->count(),
                'skipped' => $rows->where('status', 'skipped')->count(),
            ])
            ->values();

        $goalsSummary = [
            'total' => (clone $goals)->count(),
            'completed' => (clone $goals)->where('status', 'completed')->count(),
            'in_progress' => (clone $goals)->where('status', 'in_progress')->count(),
        ];

        return Inertia::render('Admin/Growth/Reports', [
            'vision' => $vision,
            'areas' => $areas,
            'progress_timeline' => $progressTimeline,
            'cashflow_series' => $cashflowSeries,
            'habit_series' => $habitSeries,
            'goals_summary' => $goalsSummary,
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = $request->user();
        $vision = $this->resolveActiveVision($request);
        $ids = $vision?->mandalaAreas()->where('user_id', $request->user()->id)->where('status', 'active')->get()
            ->toBase()->flatMap(fn ($area) => $area->actionGoalIds());
        $goals = Goal::where('user_id', $request->user()->id)->when($vision, fn ($q) => $q->where('vision_id', $vision->id))
            ->when($ids?->isNotEmpty(), fn ($q) => $q->whereIn('id', $ids))->where('status', '!=', 'cancelled')
            ->with('mandalaArea:id,name,color')->orderBy('due_date')->get();

        return response()->streamDownload(function () use ($goals) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Area', 'Title', 'Period', 'Type', 'Progress %', 'Current', 'Target', 'Unit', 'Status', 'Due Date']);
            foreach ($goals as $g) {
                fputcsv($out, [
                    $g->id,
                    $g->mandalaArea?->name ?? '-',
                    $g->title,
                    $g->period_type,
                    $g->goal_type,
                    $g->progress_percentage,
                    $g->current_value,
                    $g->target_value,
                    $g->unit,
                    $g->status,
                    $g->due_date?->format('Y-m-d'),
                ]);
            }
            fclose($out);
        }, 'synbarra-growth-goals-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function settings(Request $request): Response
    {
        $visions = Vision::where('user_id', $request->user()->id)
            ->withCount(['mandalaAreas', 'goals'])
            ->orderByDesc('year')
            ->get();

        return Inertia::render('Admin/Growth/Settings', [
            'visions' => $visions,
        ]);
    }

    public function storeVision(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2025', 'max:2050'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
        ]);

        DB::transaction(function () use ($request, $validated) {
            if (! empty($validated['is_active'])) {
                Vision::where('user_id', $request->user()->id)->update(['is_active' => false]);
            }

            Vision::create(array_merge($validated, [
                'user_id' => $request->user()->id,
            ]));
        });

        return back()->with('success', 'Annual Vision berhasil dibuat.');
    }

    public function updateVision(Request $request, Vision $vision): RedirectResponse
    {
        $this->authorizeOwnership($vision);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $vision, $validated) {
            if (! empty($validated['is_active'])) {
                Vision::where('user_id', $request->user()->id)
                    ->where('id', '!=', $vision->id)
                    ->update(['is_active' => false]);
            }

            $vision->update($validated);
        });

        return back()->with('success', 'Annual Vision berhasil diperbarui.');
    }
}
