<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\Goal;
use App\Models\Growth\JournalEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class JournalController extends BaseGrowthController
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        $entries = JournalEntry::where('user_id', $user->id)
            ->when($request->filled('entry_type'), fn ($q) => $q->where('entry_type', $request->string('entry_type')))
            ->when($request->filled('date'), fn ($q) => $q->whereDate('entry_date', $request->string('date')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->string('search') . '%';
                $q->where(fn ($sub) => $sub->where('title', 'like', $term)->orWhere('content', 'like', $term));
            })
            ->with('relatedGoal:id,title')
            ->orderByDesc('entry_date')
            ->orderByDesc('created_at')
            ->get();

        $goals = Goal::where('user_id', $user->id)->orderBy('title')->get(['id', 'title']);

        return Inertia::render('Admin/Growth/Journal', [
            'entries' => $entries,
            'goals' => $goals,
            'filters' => $request->only(['entry_type', 'date', 'search']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'related_goal_id' => ['nullable', 'integer', 'exists:goals,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'entry_type' => ['required', 'in:daily,weekly_reflection,monthly_reflection,lessons_learned,achievement,personal_notes'],
            'entry_date' => ['required', 'date'],
            'mood' => ['nullable', 'string', 'max:32'],
            'tags' => ['nullable', 'array'],
            'is_private' => ['boolean'],
        ]);

        JournalEntry::create(array_merge($validated, [
            'user_id' => $request->user()->id,
            'is_private' => $validated['is_private'] ?? true,
        ]));

        return back()->with('success', 'Catatan jurnal berhasil disimpan.');
    }

    public function update(Request $request, JournalEntry $journal): RedirectResponse
    {
        $this->authorizeOwnership($journal);

        $validated = $request->validate([
            'related_goal_id' => ['nullable', 'integer', 'exists:goals,id'],
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'entry_type' => ['required', 'in:daily,weekly_reflection,monthly_reflection,lessons_learned,achievement,personal_notes'],
            'entry_date' => ['required', 'date'],
            'mood' => ['nullable', 'string', 'max:32'],
            'tags' => ['nullable', 'array'],
            'is_private' => ['boolean'],
        ]);

        $journal->update($validated);

        return back()->with('success', 'Catatan jurnal diperbarui.');
    }

    public function destroy(JournalEntry $journal): RedirectResponse
    {
        $this->authorizeOwnership($journal);
        $journal->delete();

        return back()->with('success', 'Catatan jurnal dihapus.');
    }
}
