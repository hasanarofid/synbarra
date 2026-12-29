<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Review;
use App\Models\Growth\UserReminder;
use App\Services\Growth\DailyExecution;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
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
        $zone = UserReminder::timezoneFor($request->user()->id);
        $date = $request->validate(['date' => ['nullable', 'date_format:Y-m-d']])['date'] ?? Carbon::today($zone)->toDateString();

        $reviews = Review::where('user_id', $request->user()->id)
            ->whereIn('review_type', $type === 'weekly' ? ['weekly'] : ['monthly', 'quarterly'])
            ->orderByDesc('period_start')
            ->get();

        return Inertia::render('Admin/Growth/Reviews', [
            'active_type' => $type,
            'vision' => $vision,
            'reviews' => $reviews,
            'weekly_summary' => $type === 'weekly' ? app(DailyExecution::class)->week($request->user()->id, Carbon::parse($date, $zone)) : null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'vision_id' => ['nullable', 'integer', Rule::exists('visions', 'id')->where('user_id', $request->user()->id)->withoutTrashed()],
            'review_type' => ['required', 'in:weekly,monthly,quarterly'],
            'period_label' => ['required', 'string', 'max:64'],
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
            'answers' => ['required', 'array'],
            'answers.next_priorities' => ['nullable', 'array', 'max:3'],
            'answers.next_priorities.*' => ['string', 'max:255'],
            'overall_rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'summary' => ['nullable', 'string'],
        ]);

        if ($validated['review_type'] === 'weekly') {
            $zone = UserReminder::timezoneFor($request->user()->id);
            $week = app(DailyExecution::class)->week($request->user()->id, Carbon::parse($validated['period_start'], $zone));
            $validated['period_start'] = $week['start'];
            $validated['period_end'] = $week['end'];
            $validated['answers']['execution'] = $week;
            Review::updateOrCreate(['user_id' => $request->user()->id, 'review_type' => 'weekly', 'period_start' => $week['start']], $validated);
            return back()->with('success', 'Weekly Review disimpan.');
        }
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
            'answers.next_priorities' => ['nullable', 'array', 'max:3'],
            'answers.next_priorities.*' => ['string', 'max:255'],
            'overall_rating' => ['nullable', 'integer', 'min:1', 'max:10'],
            'summary' => ['nullable', 'string'],
        ]);

        if ($review->review_type === 'weekly') {
            unset($validated['period_start'], $validated['period_end']);
            $validated['answers']['execution'] = $review->answers['execution'] ?? null;
        }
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
