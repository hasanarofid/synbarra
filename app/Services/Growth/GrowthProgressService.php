<?php

namespace App\Services\Growth;

use App\Models\Growth\Goal;
use App\Models\Growth\Habit;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\ProgressLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GrowthProgressService
{
    /**
     * Record a manual progress update without overwriting historical logs.
     */
    public function logManualProgress(Goal $goal, float $newPercentage, ?float $newValue = null, ?string $notes = null): ProgressLog
    {
        return DB::transaction(function () use ($goal, $newPercentage, $newValue, $notes) {
            $goal = Goal::lockForUpdate()->findOrFail($goal->id);
            $prevValue = $goal->current_value;
            $prevPct = (float) $goal->progress_percentage;

            $clampedPct = max(0, min(100, round($newPercentage, 2)));
            if ($goal->goal_type === 'measurable' && $goal->target_value > 0) {
                if ($newValue === null) {
                    $newValue = round($goal->target_value * $clampedPct / 100, 2);
                    if ($clampedPct < 100 && $newValue >= $goal->target_value) {
                        $newValue = round($goal->target_value - 0.01, 2);
                    }
                }
                $clampedPct = $newValue >= $goal->target_value ? 100 : min(99.99, round(($newValue / $goal->target_value) * 100, 2));
            }

            $goal->update([
                'current_value' => $newValue ?? $goal->current_value,
                'progress_percentage' => $clampedPct,
                'status' => $this->resolveStatus($goal->status, $clampedPct),
            ]);

            $log = ProgressLog::create([
                'user_id' => $goal->user_id,
                'goal_id' => $goal->id,
                'previous_value' => $prevValue,
                'new_value' => $newValue ?? $prevValue,
                'previous_percentage' => $prevPct,
                'new_percentage' => $clampedPct,
                'source' => 'manual',
                'notes' => $notes,
                'logged_at' => now(),
            ]);

            $this->syncMandalaAreaProgress($goal->mandalaArea, $goal, $notes);

            return $log;
        });
    }

    /**
     * Recalculate goal progress from tasks or milestones when progress_mode is automatic.
     * Prevents double-counting with manual progress.
     */
    public function syncAutomaticProgress(Goal $goal, string $source = 'task_auto', ?string $notes = null): void
    {
        if ($goal->progress_mode === 'manual') {
            return;
        }

        DB::transaction(function () use ($goal, $source, $notes) {
            $prevValue = $goal->current_value;
            $prevPct = (float) $goal->progress_percentage;
            $newPct = $prevPct;

            if ($goal->progress_mode === 'tasks') {
                $total = $goal->tasks()->where('status', '!=', 'cancelled')->count();
                $done = $goal->tasks()->where('status', 'completed')->count();
                $newPct = $total > 0 ? round(($done / $total) * 100, 2) : 0;
            } elseif ($goal->progress_mode === 'milestones') {
                $total = $goal->milestones()->count();
                $done = $goal->milestones()->where('is_completed', true)->count();
                $newPct = $total > 0 ? round(($done / $total) * 100, 2) : 0;
            }

            if ($newPct !== $prevPct) {
                $goal->update([
                    'progress_percentage' => $newPct,
                    'status' => $this->resolveStatus($goal->status, $newPct),
                ]);

                ProgressLog::create([
                    'user_id' => $goal->user_id,
                    'goal_id' => $goal->id,
                    'previous_value' => $prevValue,
                    'new_value' => $prevValue,
                    'previous_percentage' => $prevPct,
                    'new_percentage' => $newPct,
                    'source' => $source,
                    'notes' => $notes ?? 'Automatic progress sync',
                    'logged_at' => now(),
                ]);

                $this->syncMandalaAreaProgress($goal->mandalaArea);
            }
        });
    }

    public function syncMandalaAreaProgress(?MandalaArea $area, ?Goal $changed = null, ?string $note = null): void
    {
        if (! $area) {
            return;
        }

        $area = MandalaArea::lockForUpdate()->findOrFail($area->id);
        $ids = $area->actionGoalIds();
        $actions = $area->actions;
        if ($changed && in_array($changed->id, $ids, true)) {
            foreach ($actions as $index => $action) {
                if (($action['goal_id'] ?? null) === $changed->id) {
                    $actions[$index] = $changed->mandalaAction($note ?? $action['note']);
                }
            }
        }
        $avg = $area->goals()->where('user_id', $area->user_id)->where('vision_id', $area->vision_id)
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->where('status', '!=', 'cancelled')->avg('progress_percentage');

        $area->update([
            'actions' => $actions,
            'current_progress' => round((float) ($avg ?? 0), 2),
        ]);
    }

    /**
     * Calculate current & longest streak for a habit, treating 'skipped' as neutral (streak preserved).
     */
    public function calculateHabitStreaks(Habit $habit): array
    {
        $logs = $habit->logs()
            ->orderByDesc('log_date')
            ->get()
            ->keyBy(fn ($log) => $log->log_date->format('Y-m-d'));

        $currentStreak = 0;
        $cursor = Carbon::today();

        // Allow today to be unlogged yet without breaking yesterday's streak
        if (! $logs->has($cursor->format('Y-m-d'))) {
            $cursor->subDay();
        }

        while ($logs->has($cursor->format('Y-m-d'))) {
            $log = $logs->get($cursor->format('Y-m-d'));
            if ($log->status === 'completed') {
                $currentStreak++;
            } elseif ($log->status === 'missed') {
                break;
            }
            // 'skipped' preserves streak without incrementing
            $cursor->subDay();
        }

        // Longest streak across all history
        $longest = 0;
        $running = 0;
        foreach ($logs->sortKeys() as $log) {
            if ($log->status === 'completed') {
                $running++;
                $longest = max($longest, $running);
            } elseif ($log->status === 'missed') {
                $running = 0;
            }
        }

        return [
            'current_streak' => $currentStreak,
            'longest_streak' => max($longest, $currentStreak),
        ];
    }

    private function resolveStatus(string $currentStatus, float $percentage): string
    {
        if ($currentStatus === 'cancelled' || $currentStatus === 'on_hold') {
            return $currentStatus;
        }
        if ($percentage >= 100) {
            return 'completed';
        }
        if ($percentage > 0) {
            return 'in_progress';
        }

        return 'not_started';
    }
}
