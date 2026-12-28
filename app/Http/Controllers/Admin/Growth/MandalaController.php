<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\MandalaArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class MandalaController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $vision = $this->resolveActiveVision($request);

        $areas = $vision
            ? MandalaArea::where('user_id', $request->user()->id)
                ->where('vision_id', $vision->id)
                ->orderBy('position')
                ->with(['goals' => function ($q) {
                    $q->whereNull('parent_goal_id')
                        ->where('status', '!=', 'cancelled')
                        ->with(['subGoals', 'tasks'])
                        ->orderBy('due_date');
                }])
                ->get()
            : collect();

        return Inertia::render('Admin/Growth/MandalaChart', [
            'vision' => $vision,
            'areas' => $areas,
        ]);
    }

    public function storeArea(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vision_id' => ['required', 'integer', 'exists:visions,id'],
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string'],
            'icon' => ['nullable', 'string', 'max:64'],
            'color' => ['nullable', 'string', 'max:32'],
            'priority' => ['integer', 'min:1', 'max:5'],
            'position' => ['integer', 'min:1', 'max:16'],
            'annual_target' => ['nullable', 'string'],
        ]);

        $nextPos = $validated['position'] ?? (MandalaArea::where('vision_id', $validated['vision_id'])->max('position') + 1);

        MandalaArea::create([
            'user_id' => $request->user()->id,
            'vision_id' => $validated['vision_id'],
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(4),
            'description' => $validated['description'] ?? null,
            'icon' => $validated['icon'] ?? 'Target',
            'color' => $validated['color'] ?? '#04D2C5',
            'priority' => $validated['priority'] ?? 1,
            'position' => $nextPos,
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
            'position' => ['integer', 'min:1', 'max:16'],
            'annual_target' => ['nullable', 'string'],
            'status' => ['in:active,inactive'],
        ]);

        $area->update($validated);

        return back()->with('success', 'Mandala Area diperbarui.');
    }

    public function destroyArea(MandalaArea $area): RedirectResponse
    {
        $this->authorizeOwnership($area);
        $area->delete();

        return back()->with('success', 'Mandala Area dihapus.');
    }
}
