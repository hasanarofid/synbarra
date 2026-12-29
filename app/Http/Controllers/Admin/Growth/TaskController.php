<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Goal;
use App\Models\Growth\Task;
use App\Services\Growth\GrowthProgressService;
use App\Services\Growth\DailyExecution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class TaskController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $tasks = Task::where('user_id', $user->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('goal_id'), fn ($q) => $q->where('goal_id', $request->integer('goal_id')))
            ->with('goal:id,title,mandala_area_id', 'goal.mandalaArea:id,name,color')
            ->orderByDesc('is_priority_focus')
            ->orderBy('due_date')
            ->get();

        $goals = Goal::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->orderBy('title')
            ->get(['id', 'title']);

        return Inertia::render('Admin/Growth/ActionPlans', [
            'tasks' => $tasks,
            'goals' => $goals,
            'filters' => $request->only(['status', 'priority', 'goal_id']),
        ]);
    }

    public function store(Request $request, GrowthProgressService $progressService): RedirectResponse
    {
        $validated = $request->validate([
            'goal_id' => ['nullable', 'integer', Rule::exists('goals', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'milestone_id' => ['nullable', 'integer', Rule::exists('milestones', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['nullable', 'in:pending,in_progress,completed,cancelled'],
            'estimated_duration' => ['nullable', 'integer', 'min:1'],
            'is_priority_focus' => ['boolean'],
        ]);

        $status = $validated['status'] ?? 'pending';

        $task = Task::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'status' => $status,
            'completion_date' => $status === 'completed' ? now() : null,
        ]));

        if ($task->goal) {
            $progressService->syncAutomaticProgress($task->goal, 'task_auto', 'Task added: ' . $task->title);
        }

        return back()->with('success', 'Task ditambahkan ke Action Plan.');
    }

    public function update(Request $request, Task $task, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($task);

        $validated = $request->validate([
            'goal_id' => ['nullable', 'integer', Rule::exists('goals', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'start_date' => ['nullable', 'date'],
            'due_date' => ['nullable', 'date'],
            'priority' => ['required', 'in:low,medium,high,critical'],
            'status' => ['required', 'in:pending,in_progress,completed,cancelled'],
            'estimated_duration' => ['nullable', 'integer', 'min:1'],
            'actual_duration' => ['nullable', 'integer', 'min:0'],
            'is_priority_focus' => ['boolean'],
        ]);

        $validated['completion_date'] = $validated['status'] === 'completed'
            ? ($task->completion_date ?? now())
            : null;

        $task->update($validated);
        app(DailyExecution::class)->syncTask($task);

        if ($task->goal) {
            $progressService->syncAutomaticProgress($task->goal, 'task_auto', 'Task updated: ' . $task->title);
        }

        return back()->with('success', 'Task diperbarui.');
    }

    public function toggleComplete(Task $task, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($task);

        $nextStatus = $task->status === 'completed' ? 'pending' : 'completed';
        $task->update([
            'status' => $nextStatus,
            'completion_date' => $nextStatus === 'completed' ? now() : null,
            'actual_duration' => $task->actual_duration,
        ]);
        app(DailyExecution::class)->syncTask($task);

        if ($task->goal) {
            $progressService->syncAutomaticProgress($task->goal, 'task_auto', 'Task ' . $nextStatus . ': ' . $task->title);
        }

        return back()->with('success', $nextStatus === 'completed' ? 'Task selesai!' : 'Task dibuka kembali.');
    }

    public function destroy(Task $task, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($task);
        $goal = $task->goal;
        $task->delete();

        if ($goal) {
            $progressService->syncAutomaticProgress($goal, 'task_auto', 'Task removed');
        }

        return back()->with('success', 'Task dihapus.');
    }

    public function convertGoalToTasks(Request $request, Goal $goal, GrowthProgressService $progressService): RedirectResponse
    {
        $this->authorizeOwnership($goal);

        $validated = $request->validate([
            'titles' => ['required', 'array', 'min:1'],
            'titles.*' => ['required', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($request, $goal, $validated, $progressService) {
            foreach ($validated['titles'] as $title) {
                Task::create([
                    'user_id' => $request->user()->id,
                    'goal_id' => $goal->id,
                    'title' => trim($title),
                    'priority' => $goal->priority,
                    'status' => 'pending',
                    'start_date' => now()->toDateString(),
                    'due_date' => $goal->due_date?->format('Y-m-d'),
                ]);
            }
            $progressService->syncAutomaticProgress($goal, 'task_auto', 'Converted goal into tasks');
        });

        return back()->with('success', count($validated['titles']) . ' task berhasil dibuat dari goal.');
    }
}
