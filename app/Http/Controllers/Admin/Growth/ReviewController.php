<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReviewController extends BaseGrowthController
{
    public function weekly(Request $request): Response
    {
        return $this->renderReviewPage($request, 'weekly');
    }

    public function monthly(Request $request): Response
    {
        $type = in_array($request->string('tab')->toString(), ['monthly', 'quarterly'], true)
            ? $request->string('tab')->toString()
            : 'monthly';

        return $this->renderReviewPage($request, $type);
    }

    private function renderReviewPage(Request $request, string $type): Response
    {
        $vision = $this->resolveActiveVision($request);

        $reviews = Review::where('user_id', $request->user()->id)
            ->whereIn('review_type', $type === 'weekly' ? ['weekly'] : ['monthly', 'quarterly'])
            ->orderByDesc('period_start')
            ->get();

        return Inertia::render('Admin/Growth/Reviews', [
            'active_type' => $type,
            'vision' => $vision,
            'reviews' => $reviews,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vision_id' => ['nullable', 'integer', 'exists:visions,id'],
            'review_type' => ['required', 'in:weekly,monthly,quarterly'],
            'period_label' => ['required', 'string', 'max:64'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'answers' => ['required', 'array'],
            'overall_rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'summary' => ['nullable', 'string'],
        ]);

        Review::create(array_merge($validated, [
            'user_id' => $request->user()->id,
        ]));

        return back()->with('success', 'Review berhasil disimpan ke riwayat.');
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        $this->authorizeOwnership($review);

        $validated = $request->validate([
            'period_label' => ['required', 'string', 'max:64'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'answers' => ['required', 'array'],
            'overall_rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'summary' => ['nullable', 'string'],
        ]);

        $review->update($validated);

        return back()->with('success', 'Review diperbarui.');
    }

    public function destroy(Review $review): RedirectResponse
    {
        $this->authorizeOwnership($review);
        $review->delete();

        return back()->with('success', 'Review dihapus.');
    }
}
