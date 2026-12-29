<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Goal;
use App\Models\Growth\MandalaArea;
use App\Models\Growth\Milestone;
use App\Models\Growth\ProgressLog;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class GoalController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $vision = $this->resolveActiveVision($request);

        $goals = Goal::where('user_id', $user->id)
            ->when($vision, fn ($q) => $q->where('vision_id', $vision->id))
            ->when($request->filled('area_id'), fn ($q) => $q->where('mandala_area_id', $request->integer('area_id')))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('period_type'), fn ($q) => $q->where('period_type', $request->string('period_type')))
            ->with(['mandalaArea:id,name,color', 'parentGoal:id,title', 'subGoals:id,parent_goal_id,title,progress_percentage,status', 'milestones', 'tasks:id,goal_id,title,status,due_date'])
            ->withCount(['tasks', 'milestones', 'progressLogs'])
            ->orderByDesc('created_at')
            ->get();

        $areas = $vision
            ? MandalaArea::where('user_id', $user->id)->where('vision_id', $vision->id)->where('status', 'active')->orderBy('position')->get(['id', 'name', 'color'])
            : collect();

        return Inertia::render('Admin/Growth/Goals', [
            'vision' => $vision,
            'areas' => $areas,
            'goals' => $goals,
            'filters' => $request->only(['area_id', 'status', 'period_type']),
        ]);
    }

    public function store(Request $request, GrowthProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'vision_id' => ['required', 'integer', Rule::exists('visions', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'mandala_area_id' => ['nullable', 'integer', $this->relatedRecord('mandala_areas', $request->integer('vision_id'))],
            'parent_goal_id' => ['nullable', 'integer', $this->relatedRecord('goals', $request->integer('vision_id'))],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'period_type' => ['required', 'in:yearly,quarterly,monthly,weekly,custom'],
            'goal_type' => ['required', 'in:measurable,non_measurable'],
            'progress_mode' => ['required', 'in:manual,tasks,milestones'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'target_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'current_value' => ['nullable', 'numeric', 'min:0'],
            'unit' => ['nullable', 'string', 'max:64'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:not_started,in_progress,on_hold,completed,cancelled'],
            'notes' => ['nullable', 'string'],
        ]);

        DB::transaction(function () use ($request, $validated, $progressService) {
            $pct = 0;
            if ($validated['goal_type'] === 'measurable' && ! empty($validated['target_value']) && ! empty($validated['current_value'])) {
                $pct = min(100, round(($validated['current_value'] / $validated['target_value']) * 100, 2));
            }

            $goal = Goal::create(array_merge($validated, [
                'user_id' => $request->user()->id,
                'current_value' => $validated['current_value'] ?? 0,
                'progress_percentage' => $pct,
            ]));

            ProgressLog::create([
                'user_id' => $request->user()->id,
                'goal_id' => $goal->id,
                'previous_value' => 0,
                'new_value' => $goal->current_value,
                'previous_percentage' => 0,
                'new_percentage' => $pct,
                'source' => 'manual',
                'notes' => 'Goal created',
                'logged_at' => now(),
            ]);

            $progressService->syncMandalaAreaProgress($goal->mandalaArea);
        });

        return back()->with('success', 'Goal berhasil dibuat.');
    }

    private function relatedRecord(string $table, int $visionId): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists($table, 'id')->where('user_id', auth()->id())->where('vision_id', $visionId)->withoutTrashed();
    }

    public function update(Request $request, Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $validated = $request->validate([
            'mandala_area_id' => ['nullable', 'integer', $this->relatedRecord('mandala_areas', $goal->vision_id)],
            'parent_goal_id' => ['nullable', 'integer', $this->relatedRecord('goals', $goal->vision_id)],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'period_type' => ['required', 'in:yearly,quarterly,monthly,weekly,custom'],
            'goal_type' => ['required', 'in:measurable,non_measurable'],
            'progress_mode' => ['required', 'in:manual,tasks,milestones'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'target_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'unit' => ['nullable', 'string', 'max:64'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:not_started,in_progress,on_hold,completed,cancelled'],
            'notes' => ['nullable', 'string'],
        ]);

        if (($validated['parent_goal_id'] ?? null) == $goal->id) {
            return back()->with('error', 'Goal tidak dapat menjadi parent bagi dirinya sendiri.');
        }

        DB::transaction(function () use ($goal, $validated, $progressService) {
            $goal = Goal::lockForUpdate()->findOrFail($goal->id);
            $previousArea = $goal->mandalaArea;
            if ($goal->isMandalaAction()) {
                if (($validated['mandala_area_id'] ?? null) != $goal->mandala_area_id || $validated['progress_mode'] !== 'manual'
                    || $validated['goal_type'] !== 'measurable' || ($validated['target_value'] ?? 0) <= 0) {
                    throw ValidationException::withMessages(['mandala_area_id' => 'Aksi Mandala harus tetap di area asal, dengan target positif dan progres manual.']);
                }
                if (in_array($validated['status'], ['cancelled', 'on_hold'])) {
                    throw ValidationException::withMessages(['status' => 'Gunakan progres untuk menentukan status aksi Mandala.']);
                }
                $goal->update($validated);
                if ($goal->wasChanged('target_value') || $goal->wasChanged('status')) {
                    $value = $goal->current_value;
                    if ($goal->wasChanged('status')) {
                        $value = match ($validated['status']) {
                            'completed' => max($value, $goal->target_value),
                            'not_started' => 0,
                            default => $value,
                        };
                    }
                    $progressService->logManualProgress($goal, 0, $value, $validated['notes'] ?? null);
                } else {
                    $progressService->syncMandalaAreaProgress($previousArea, $goal);
                }
                return;
            }
            $goal->update($validated);
            if ($goal->wasChanged('mandala_area_id')) {
                $progressService->syncMandalaAreaProgress($previousArea);
                $goal->unsetRelation('mandalaArea');
            }
            $progressService->syncMandalaAreaProgress($goal->mandalaArea);
        });

        return back()->with('success', 'Goal diperbarui.');
    }

    public function destroy(Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);
        if ($goal->isMandalaAction()) {
            throw ValidationException::withMessages(['goal' => 'Aksi Mandala tidak dapat dihapus dari Goals & Targets.']);
        }
        $area = $goal->mandalaArea;
        $goal->delete();
        $progressService->syncMandalaAreaProgress($area);

        return back()->with('success', 'Goal dihapus.');
    }

    public function duplicate(Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $copy = $goal->replicate(['progress_percentage', 'current_value', 'status']);
        $copy->title = $goal->title . ' (Copy)';
        $copy->current_value = 0;
        $copy->progress_percentage = 0;
        $copy->status = 'not_started';
        $copy->save();
        $progressService->syncMandalaAreaProgress($copy->mandalaArea);

        return back()->with('success', 'Goal berhasil diduplikasi.');
    }

    public function logProgress(Request $request, Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $validated = $request->validate([
            'new_percentage' => ['required', 'numeric', 'min:0', 'max:100'],
            'new_value' => ['nullable', 'numeric', 'min:0', 'max:9999999999999.99', 'decimal:0,2'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $progressService->logManualProgress(
            $goal,
            (float) $validated['new_percentage'],
            isset($validated['new_value']) ? (float) $validated['new_value'] : null,
            $validated['notes'] ?? null
        );

        return back()->with('success', 'Progress log tersimpan (riwayat historis terjaga).');
    }

    public function progressPage(Request $request): Response
    {
        $user = $request->user();
        $goals = Goal::where('user_id', $user->id)
            ->with('mandalaArea:id,name,color')
            ->orderBy('title')
            ->get(['id', 'mandala_area_id', 'title', 'goal_type', 'progress_mode', 'target_value', 'current_value', 'unit', 'progress_percentage', 'status']);

        $logs = ProgressLog::where('user_id', $user->id)
            ->when($request->filled('goal_id'), fn ($q) => $q->where('goal_id', $request->integer('goal_id')))
            ->with('goal:id,title,unit,mandala_area_id', 'goal.mandalaArea:id,name,color')
            ->orderByDesc('logged_at')->orderByDesc('id')
            ->limit(100)
            ->get();

        return Inertia::render('Admin/Growth/ProgressTracking', [
            'goals' => $goals,
            'logs' => $logs,
            'selected_goal_id' => $request->integer('goal_id') ?: null,
        ]);
    }

    public function storeMilestone(Request $request, Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'due_date' => ['nullable', 'date'],
        ]);

        Milestone::create([
            'user_id' => $request->user()->id,
            'goal_id' => $goal->id,
            'title' => $validated['title'],
            'due_date' => $validated['due_date'] ?? null,
            'sort_order' => $goal->milestones()->count() + 1,
        ]);

        $progressService->syncAutomaticProgress($goal, 'milestone_auto', 'Milestone added');

        return back()->with('success', 'Milestone ditambahkan.');
    }

    public function toggleMilestone(Milestone $milestone, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($milestone);

        $next = ! $milestone->is_completed;
        $milestone->update([
            'is_completed' => $next,
            'completed_at' => $next ? now() : null,
        ]);

        $progressService->syncAutomaticProgress($milestone->goal, 'milestone_auto', 'Milestone updated: ' . $milestone->title);

        return back()->with('success', 'Status milestone diperbarui.');
    }

    public function destroyMilestone(Milestone $milestone, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($milestone);
        $goal = $milestone->goal;
        $milestone->delete();
        $progressService->syncAutomaticProgress($goal, 'milestone_auto', 'Milestone removed');

        return back()->with('success', 'Milestone dihapus.');
    }
}
