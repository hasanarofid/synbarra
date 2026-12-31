<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Growth\DailyPlan;
use App\Models\Growth\Goal;
use App\Models\Growth\Review;
use App\Models\Growth\Task;
use App\Models\Growth\UserReminder;
use App\Models\Growth\Vision;
use App\Models\User;
use App\Services\Growth\DailyExecution;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MandalaController extends Controller
{
    public function show(Request $request, DailyExecution $execution): JsonResponse
    {
        $id = $request->user()->id;
        $zone = UserReminder::timezoneFor($id);
        $today = Carbon::today($zone)->toDateString();
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d'])['date'] ?? $today;
        $day = Carbon::parse($date, $zone);
        $vision = Vision::where('user_id', $id)->where('year', 2027)->first();
        $areas = $vision?->mandalaAreas()->where('user_id', $id)->orderBy('position')
            ->get(['id', 'slug', 'name', 'annual_target', 'current_progress']) ?? collect();
        $goals = Goal::where('user_id', $id)->whereIn('mandala_area_id', $areas->pluck('id'))->where('vision_id', $vision?->id)->where('status', '!=', 'cancelled')
            ->orderBy('due_date')->get(['id', 'mandala_area_id', 'title', 'status', 'due_date', 'progress_mode',
                'target_value', 'current_value', 'unit', 'progress_percentage']);
        $plan = DailyPlan::where('user_id', $id)->where('plan_date', $date)->with('items.task.goal:id,title,mandala_area_id')->first();
        $items = ($plan?->items ?? collect())->sortBy(fn ($item) => $item->mit_slot ?? 4)->values()->map(fn ($item) => [
            'id' => $item->id, 'title' => $item->title, 'priority' => $item->priority, 'mit_slot' => $item->mit_slot,
            'goal' => $item->task?->goal?->title, 'area_id' => $item->task?->goal?->mandala_area_id,
            'estimated_duration' => $item->estimated_duration, 'actual_duration' => $item->actual_duration,
            'notes' => $item->notes, 'obstacles' => $item->obstacles, 'completed' => (bool) $item->completed_at,
            'rescheduled_to' => $item->rescheduled_to,
        ]);
        $tasks = Task::where('user_id', $id)->whereIn('status', ['pending', 'in_progress'])
            ->whereDoesntHave('planItems', fn ($q) => $q->whereNull('rescheduled_to'))
            ->orderBy('due_date')->get(['id', 'title', 'goal_id', 'due_date', 'priority', 'estimated_duration']);
        $week = $execution->week($id, $day);
        $reviews = Review::where('user_id', $id)->where(function ($q) use ($week, $day, $date) {
            $q->where(fn ($q) => $q->where('review_type', 'weekly')->where('period_start', $week['start']))
                ->orWhere(fn ($q) => $q->where('review_type', 'monthly')->whereBetween('period_start', [
                    $day->copy()->startOfMonth()->toDateString(), $day->copy()->endOfMonth()->toDateString(),
                ]));
        })->latest('id')->get(['review_type', 'answers', 'summary'])->unique('review_type')->keyBy('review_type');

        return response()->json(['success' => true, 'date' => $date, 'today' => $today, 'timezone' => $zone,
            'vision' => $vision?->title, 'areas' => $areas, 'goals' => $goals, 'tasks' => $tasks, 'items' => $items,
            'notes' => $plan?->notes, 'week' => $week, 'reviews' => (object) $reviews->all()]);
    }

    public function progress(Request $request, Goal $goal, GrowthProgressService $progress): JsonResponse
    {
        $id = $request->user()->id;
        abort_unless($goal->user_id == $id, 403);
        $data = $request->validate(['value' => 'required|numeric|min:0|max:9999999999999.99|decimal:0,2', 'notes' => 'required|string|max:2000']);
        DB::transaction(function () use ($id, $goal, $data, $progress) {
            User::lockForUpdate()->findOrFail($id);
            $goal = Goal::where('user_id', $id)->lockForUpdate()->findOrFail($goal->id);
            abort_unless($goal->progress_mode === 'manual' && $goal->goal_type === 'measurable' && $goal->target_value > 0
                && in_array($goal->status, ['in_progress', 'not_started']) && $goal->mandalaArea?->slug !== 'english-mastery'
                && Vision::where('user_id', $id)->where('year', 2027)->whereKey($goal->vision_id)->exists(), 422, 'Target tidak dapat diperbarui di sini.');
            $progress->logManualProgress($goal, 0, $data['value'], $data['notes']);
        });
        return response()->json(['success' => true]);
    }

    public function review(Request $request, DailyExecution $execution): JsonResponse
    {
        $id = $request->user()->id;
        $data = $request->validate(['date' => 'required|date_format:Y-m-d', 'type' => 'required|in:weekly,monthly',
            'result' => 'required|string|max:2000', 'next' => 'nullable|string|max:2000']);
        $zone = UserReminder::timezoneFor($id);
        $day = Carbon::parse($data['date'], $zone);
        abort_if($day->isAfter(Carbon::today($zone)), 422, 'Tanggal ini belum tiba.');
        $weekly = $data['type'] === 'weekly';
        $start = $weekly ? $day->copy()->startOfWeek() : $day->copy()->startOfMonth();
        $end = $weekly ? $day->copy()->endOfWeek() : $day->copy()->endOfMonth();
        DB::transaction(function () use ($id, $data, $weekly, $start, $end, $execution) {
            User::lockForUpdate()->findOrFail($id);
            $review = Review::where('user_id', $id)->where('review_type', $data['type'])
                ->whereBetween('period_start', [$start->toDateString(), $end->toDateString()])->latest('id')->first();
            $answers = $review?->answers ?? [];
            $answers[$weekly ? 'accomplished' : 'goals_achieved'] = $data['result'];
            $answers['improve'] = $data['next'] ?? '';
            if ($weekly) $answers['execution'] ??= $execution->week($id, $start);
            if ($review) {
                $review->update(['answers' => $answers]);
            } else {
                Review::create(['user_id' => $id, 'review_type' => $data['type'], 'answers' => $answers,
                    'vision_id' => Vision::where('user_id', $id)->where('year', 2027)->value('id'),
                    'period_label' => $weekly ? $start->toDateString().' – '.$end->toDateString() : $start->format('Y-m'),
                    'period_start' => $start->toDateString(), 'period_end' => $end->toDateString()]);
            }
        });
        return response()->json(['success' => true]);
    }
}