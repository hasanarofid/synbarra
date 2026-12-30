<?php

namespace App\Http\Controllers\Api\EnglishCoach;

use App\Http\Controllers\Controller;
use App\Models\Growth\MandalaArea;
use App\Services\EnglishCoach\MandalaMaterials;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MandalaPracticeController extends Controller
{
    private const GOALS = [
        'Daily Listening' => ['listening', 1800, 'jam'],
        'Daily Speaking' => ['speaking', 1200, 'sesi'],
        'Shadowing Practice' => ['shadowing', 900, 'sesi'],
        'Technical Vocabulary' => ['vocabulary', 0, 'kata dan frasa'],
        'Technical Conversation' => ['technical', 0, 'sesi'],
        'Mock Interview' => ['interview', 0, 'simulasi'],
        'Grammar Improvement' => ['grammar', 0, 'kursus'],
        'English Assessment' => ['assessment', 0, 'evaluasi bulanan'],
    ];

    private function area(Request $request, bool $lock = false): ?MandalaArea
    {
        return MandalaArea::where('user_id', $request->user()->id)
            ->where('slug', 'english-mastery')->where('status', 'active')
            ->whereHas('vision', fn ($q) => $q->where('year', 2027)->where('user_id', $request->user()->id))
            ->when($lock, fn ($q) => $q->lockForUpdate())->first();
    }

    private function goals(MandalaArea $area)
    {
        return $area->goals()->where('user_id', $area->user_id)->where('vision_id', $area->vision_id)
            ->whereIn('id', $area->actionGoalIds())->whereNotIn('status', ['cancelled', 'on_hold'])
            ->where('goal_type', 'measurable')->where('progress_mode', 'manual')->where('target_value', '>', 0)
            ->get()->filter(fn ($goal) => isset(self::GOALS[$goal->title]) && self::GOALS[$goal->title][2] === $goal->unit
                && $goal->start_date && $goal->due_date);
    }

    public function index(Request $request): JsonResponse
    {
        $area = $this->area($request);
        $day = now('Asia/Jakarta')->toDateString();
        $items = [];
        if ($area) {
            $goals = $this->goals($area);
            foreach (self::GOALS as $title => [$key, $daily]) {
                $goal = $goals->firstWhere('title', $title);
                if (! $goal) continue;
                $logs = DB::table('english_practices')->where('goal_id', $goal->id)->where('user_id', $area->user_id);
                $today = (clone $logs)->where('day', $day);
                $items[] = [
                    'id' => $goal->id, 'key' => $key, 'title' => $title, 'description' => $goal->description,
                    'target' => $goal->target_value, 'value' => $goal->current_value, 'unit' => $goal->unit,
                    'daily' => $daily, 'seconds' => (int) $today->sum('seconds'), 'count' => $today->count(),
                    'start' => $goal->start_date?->toDateString(), 'end' => $goal->due_date?->toDateString(),
                    'enabled' => $day >= $goal->start_date?->toDateString() && $day <= $goal->due_date?->toDateString()
                        && $goal->current_value < $goal->target_value,
                ];
            }
        }
        return response()->json(['success' => true, 'day' => $day, 'target' => $area?->annual_target, 'goals' => $items]);
    }

    public function materials(string $key): JsonResponse
    {
        $items = MandalaMaterials::for($key);
        abort_if($items === null, 404);

        return response()->json(['success' => true, 'key' => $key, 'items' => $items]);
    }

    public function store(Request $request, GrowthProgressService $progress): JsonResponse
    {
        $data = $request->validate([
            'goal_id' => 'required|integer', 'session_id' => 'required|uuid', 'day' => 'required|date_format:Y-m-d',
            'seconds' => 'sometimes|integer|between:1,3600', 'term' => 'sometimes|string|max:100', 'note' => 'sometimes|string|max:1000',
        ]);
        DB::transaction(function () use ($request, $data, $progress) {
            $area = $this->area($request, true);
            abort_unless($area, 404);
            $goal = $this->goals($area)->firstWhere('id', $data['goal_id']);
            abort_unless($goal, 404);
            $logs = DB::table('english_practices')->where('user_id', $area->user_id);
            if ((clone $logs)->where('session_id', $data['session_id'])->exists()) return;
            $day = now('Asia/Jakarta')->toDateString();
            abort_unless($day === $data['day'] && $day >= $goal->start_date?->toDateString()
                && $day <= $goal->due_date?->toDateString() && $goal->current_value < $goal->target_value, 422, 'Target tidak aktif. Muat ulang rencana.');
            [$key, $daily] = self::GOALS[$goal->title];
            $request->validate($daily ? ['seconds' => 'required'] : ['note' => 'required|string|min:5']);
            $logs->where('goal_id', $goal->id);
            $today = (clone $logs)->where('day', $day);
            $seconds = $daily ? (int) $data['seconds'] : 0;
            $term = null;
            $delta = 1;
            if ($key === 'listening') {
                $total = $logs->sum('seconds');
                $delta = round(($total + $seconds) / 3600, 2) - round($total / 3600, 2);
            } elseif ($daily) {
                $before = $today->sum('seconds');
                $delta = (int) ($before < $daily && $before + $seconds >= $daily);
            } elseif ($key === 'vocabulary') {
                $request->validate(['term' => 'required|string|max:100']);
                $term = Str::lower(Str::squish($data['term']));
                if ($logs->where('term', $term)->exists()) {
                    throw ValidationException::withMessages(['term' => 'Istilah sudah dicatat.']);
                }
            } elseif ($key === 'assessment') {
                abort_if($logs->where('day', 'like', substr($day, 0, 7).'%')->exists(), 422, 'Evaluasi bulan ini sudah dicatat.');
            }
            DB::table('english_practices')->insert([
                'user_id' => $area->user_id, 'goal_id' => $goal->id, 'session_id' => $data['session_id'],
                'day' => $day, 'seconds' => $seconds, 'term' => $term, 'note' => $daily ? null : $data['note'],
            ]);
            if ($delta > 0) {
                $progress->logManualProgress($goal, 0, min($goal->target_value, $goal->current_value + $delta));
            }
        }, 3);
        return $this->index($request);
    }
}