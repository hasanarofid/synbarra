<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Asset;
use App\Models\Growth\FinancialRecord;
use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\HabitLog;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\ProgressLog;
use App\Models\Growth\Task;
use App\Models\Growth\Vision;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class GrowthDashboardController extends BaseGrowthController
{
    public function index(Request $request, GrowthProgressService $progressService): Response
    {
        $user = $request->user();
        $vision = $this->resolveActiveVision($request);
        $today = Carbon::today();
        $weekStart = $today->copy()->startOfWeek();
        $weekEnd = $today->copy()->endOfWeek();
        $monthStart = $today->copy()->startOfMonth();
        $monthEnd = $today->copy()->endOfMonth();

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

        $tasksCompletedWeek = Task::where('user_id', $user->id)
            ->where('status', 'completed')
            ->whereBetween('completion_date', [$weekStart, $weekEnd])
            ->count();
        $tasksPending = Task::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->count();

        $activeHabits = Habit::where('user_id', $user->id)->where('is_active', true)->get();
        $habitLogsWeek = HabitLog::where('user_id', $user->id)
            ->whereBetween('log_date', [$weekStart->toDateString(), $weekEnd->toDateString()])
            ->where('status', 'completed')
            ->count();
        $expectedHabitSlots = max(1, $activeHabits->count() * $today->dayOfWeekIso);
        $habitCompletionRate = min(100, round(($habitLogsWeek / $expectedHabitSlots) * 100, 1));

        $monthlyIncome = (float) FinancialRecord::where('user_id', $user->id)
            ->where('type', 'income')
            ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');
        $monthlyExpenses = (float) FinancialRecord::where('user_id', $user->id)
            ->where('type', 'expense')
            ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');
        $monthlySavings = (float) FinancialRecord::where('user_id', $user->id)
            ->whereIn('type', ['savings', 'investment'])
            ->whereBetween('record_date', [$monthStart->toDateString(), $monthEnd->toDateString()])
            ->sum('amount');
        $totalAssets = (float) Asset::where('user_id', $user->id)->where('asset_type', 'asset')->sum('amount');
        $totalLiabilities = (float) Asset::where('user_id', $user->id)->where('asset_type', 'liability')->sum('amount');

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

        $priorityFocus = Task::where('user_id', $user->id)
            ->whereIn('status', ['pending', 'in_progress'])
            ->orderByDesc('is_priority_focus')
            ->orderByRaw("CASE priority WHEN 'critical' THEN 1 WHEN 'high' THEN 2 WHEN 'medium' THEN 3 ELSE 4 END")
            ->orderBy('due_date')
            ->with('goal:id,title')
            ->take(3)
            ->get();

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
            'financial_overview' => [
                'monthly_income' => $monthlyIncome,
                'monthly_expenses' => $monthlyExpenses,
                'savings' => $monthlySavings,
                'total_assets' => $totalAssets,
                'net_worth' => $totalAssets - $totalLiabilities,
            ],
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

        $progressTimeline = ProgressLog::where('user_id', $user->id)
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

        $cashflowSeries = FinancialRecord::where('user_id', $user->id)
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
            'total' => Goal::where('user_id', $user->id)->when($vision, fn ($q) => $q->where('vision_id', $vision->id))->count(),
            'completed' => Goal::where('user_id', $user->id)->when($vision, fn ($q) => $q->where('vision_id', $vision->id))->where('status', 'completed')->count(),
            'in_progress' => Goal::where('user_id', $user->id)->when($vision, fn ($q) => $q->where('vision_id', $vision->id))->where('status', 'in_progress')->count(),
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
        $goals = Goal::where('user_id', $user->id)->with('mandalaArea:id,name')->orderBy('due_date')->get();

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
