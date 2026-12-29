<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Habit;
use App\Models\Growth\HabitLog;
use App\Models\Growth\MandalaArea;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class HabitController extends BaseGrowthController
{
    public function index(Request $request, GrowthProgressService $progressService): Response
    {
        $user = $request->user();
        $today = Carbon::today();
        $weekStart = $today->copy()->startOfWeek();
        $monthStart = $today->copy()->startOfMonth();

        $habits = Habit::where('user_id', $user->id)
            ->with(['mandalaArea:id,name,color', 'logs' => fn ($q) => $q->where('log_date', '>=', $today->copy()->subDays(30)->toDateString())])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get()
            ->map(function (Habit $habit) use ($today, $weekStart, $monthStart, $progressService) {
                $streaks = $progressService->calculateHabitStreaks($habit);
                $todayLog = $habit->logs->first(fn ($log) => $log->log_date->isSameDay($today));
                $weekCompleted = $habit->logs->filter(fn ($l) => $l->log_date >= $weekStart && $l->status === 'completed')->count();
                $monthCompleted = $habit->logs->filter(fn ($l) => $l->log_date >= $monthStart && $l->status === 'completed')->count();

                return array_merge($habit->toArray(), [
                    'today_status' => $todayLog?->status ?? 'pending',
                    'today_notes' => $todayLog?->notes,
                    'current_streak' => $streaks['current_streak'],
                    'longest_streak' => $streaks['longest_streak'],
                    'week_completed' => $weekCompleted,
                    'month_completed' => $monthCompleted,
                ]);
            });

        $activeHabits = $habits->filter(fn ($h) => $h['is_active'] && (! $h['start_date'] || $h['start_date'] <= $today->toDateString())
            && (! $h['end_date'] || $h['end_date'] >= $today->toDateString()) && ($h['frequency'] !== 'weekdays' || $today->isWeekday()));
        $dailyDone = $activeHabits->where('today_status', 'completed')->count();
        $dailyRate = $activeHabits->count() > 0 ? round(($dailyDone / $activeHabits->count()) * 100, 1) : 0;

        $areas = MandalaArea::where('user_id', $user->id)->where('status', 'active')->orderBy('position')->get(['id', 'name']);

        return Inertia::render('Admin/Growth/Habits', [
            'habits' => $habits->values(),
            'areas' => $areas,
            'summary' => [
                'today_date' => $today->toDateString(),
                'daily_done' => $dailyDone,
                'active_count' => $activeHabits->count(),
                'daily_rate' => $dailyRate,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mandala_area_id' => ['nullable', 'integer', Rule::exists('mandala_areas', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'frequency' => ['required', 'in:daily,weekdays,weekly,custom'],
            'target_duration' => ['nullable', 'integer', 'min:1'],
            'target_count' => ['required', 'integer', 'min:1'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'is_active' => ['boolean'],
        ]);

        Habit::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'start_date' => $validated['start_date'] ?? now()->toDateString(),
            'is_active' => $validated['is_active'] ?? true,
        ]));

        return back()->with('success', 'Habit baru berhasil ditambahkan.');
    }

    public function update(Request $request, Habit $habit): RedirectResponse
    {
        $this->authorizeOwnership($habit);

        $validated = $request->validate([
            'mandala_area_id' => ['nullable', 'integer', Rule::exists('mandala_areas', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string'],
            'frequency' => ['required', 'in:daily,weekdays,weekly,custom'],
            'target_duration' => ['nullable', 'integer', 'min:1'],
            'target_count' => ['required', 'integer', 'min:1'],
            'is_active' => ['boolean'],
        ]);

        $habit->update($validated);

        return back()->with('success', 'Habit diperbarui.');
    }

    public function logHabit(Request $request, Habit $habit): RedirectResponse
    {
        $this->authorizeOwnership($habit);

        $validated = $request->validate([
            'log_date' => ['nullable', 'date'],
            'status' => ['required', 'in:completed,skipped,missed'],
            'actual_duration' => ['nullable', 'integer', 'min:0'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $date = $validated['log_date'] ?? Carbon::today()->toDateString();

        HabitLog::updateOrCreate(
            ['habit_id' => $habit->id, 'log_date' => $date],
            [
                'user_id' => $request->user()->id,
                'status' => $validated['status'],
                'completed' => $validated['status'] === 'completed',
                'actual_duration' => $validated['actual_duration'] ?? ($validated['status'] === 'completed' ? $habit->target_duration : 0),
                'notes' => $validated['notes'] ?? null,
            ]
        );

        return back()->with('success', 'Log habit diperbarui (' . $validated['status'] . ').');
    }

    public function destroy(Habit $habit): RedirectResponse
    {
        $this->authorizeOwnership($habit);
        $habit->delete();

        return back()->with('success', 'Habit dihapus.');
    }
}
