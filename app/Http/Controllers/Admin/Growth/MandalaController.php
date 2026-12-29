<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\MandalaArea;
use App\Models\Growth\Vision;
use App\Services\Growth\Mandala2027;
use App\Services\Growth\GrowthProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MandalaController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $userId = $request->user()->id;
        $visions = Vision::where('user_id', $userId)->orderByDesc('year')->get();
        $vision = $visions->firstWhere('year', $request->integer('year', 2027));
        if (! $vision && ! $request->filled('year')) {
            $vision = $this->resolveActiveVision($request);
        }

        $areas = $vision
            ? MandalaArea::where('user_id', $request->user()->id)
                ->where('vision_id', $vision->id)
                ->orderBy('position')
                ->with(['goals' => function ($q) use ($userId, $vision) {
                    $q->where('user_id', $userId)->where('vision_id', $vision->id)
                        ->where('status', '!=', 'cancelled')
                        ->select('id', 'mandala_area_id', 'title', 'progress_percentage', 'due_date')
                        ->orderBy('due_date');
                }])
                ->get()
            : collect();

        return Inertia::render('Admin/Growth/MandalaChart', [
            'vision' => $vision,
            'years' => $visions->pluck('year')->push(2027)->unique()->sortDesc()->values(),
            'areas' => $areas,
            'preview' => (! $vision || $vision->year === 2027) && $areas->isEmpty() ? Mandala2027::areas() : [],
            'defaultTitle' => Mandala2027::TITLE,
        ]);
    }

    public function applyTemplate(Request $request): RedirectResponse
    {
        Mandala2027::apply($request->user()->id);

        return to_route('admin.growth.mandala', ['year' => 2027])->with('success', 'Template 2027 diterapkan.');
    }

    public function updateAction(Request $request, MandalaArea $area, int $index, GrowthProgressService $progress): RedirectResponse
    {
        $this->authorizeOwnership($area);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'progress' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($area, $index, $data, $progress) {
            $area = MandalaArea::lockForUpdate()->findOrFail($area->id);
            abort_unless($area->status === 'active' && $index < 8, 404);
            $actions = $area->actions ?? array_fill(0, 8, null);
            if ($goalId = $actions[$index]['goal_id'] ?? null) {
                $goal = $area->goals()->where('user_id', $area->user_id)->where('vision_id', $area->vision_id)
                    ->lockForUpdate()->findOrFail($goalId);
                $goal->update(['title' => $data['title']]);
                $value = (float) $data['progress'] === $goal->progress_percentage ? $goal->current_value : null;
                $progress->logManualProgress($goal, $data['progress'], $value, $data['note'] ?? null);
                return;
            }
            $data['progress'] += 0;
            $actions[$index] = $data;
            $area->update(['actions' => $actions]);
        }, 3);

        return back()->with('success', 'Progres aksi disimpan.');
    }

    private function positionRule(int $visionId, ?MandalaArea $area = null): \Illuminate\Validation\Rules\Unique
    {
        return Rule::unique('mandala_areas', 'position')->where('vision_id', $visionId)
            ->withoutTrashed()->ignore($area?->id);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vision_id' => ['required', 'integer', Rule::exists('visions', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:64'],
            'color' => ['nullable', 'string', 'max:32'],
            'priority' => ['integer', 'min:1', 'max:5'],
            'position' => ['required', 'integer', 'between:1,8', $this->positionRule($request->integer('vision_id'))],
            'annual_target' => ['nullable', 'string'],
        ]);

        MandalaArea::create([
            'user_id' => $request->user()->id,
            'vision_id' => $validated['vision_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? 'Target',
            'color' => $validated['color'] ?? '#04D2C5',
            'priority' => $validated['priority'] ?? 1,
            'position' => $validated['position'],
            'annual_target' => $validated['annual_target'] ?? null,
            'status' => 'active',
        ]);

        return back()->with('success', 'Mandala Area baru ditambahkan.');
    }

    public function updateArea(Request $request, MandalaArea $area): RedirectResponse
    {
        $this->authorizeOwnership($area);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:64'],
            'color' => ['nullable', 'string', 'max:32'],
            'priority' => ['integer', 'min:1', 'max:5'],
            'position' => ['integer', 'between:1,8', $this->positionRule($area->vision_id, $area)],
            'annual_target' => ['nullable', 'string'],
            'status' => ['in:active,inactive'],
        ]);

        $area->update($validated);

        return back()->with('success', 'Mandala Area diperbarui.');
    }

    public function destroyArea(MandalaArea $area): RedirectResponse
    {
        $this->authorizeOwnership($area);
        if ($area->goals()->exists() || $area->habits()->exists() || $area->actions) {
            throw ValidationException::withMessages(['area' => 'Area berisi data. Nonaktifkan area alih-alih menghapusnya.']);
        }
        $area->delete();

        return back()->with('success', 'Mandala Area dihapus.');
    }
}
