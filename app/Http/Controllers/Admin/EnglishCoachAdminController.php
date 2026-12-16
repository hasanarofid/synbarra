<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EnglishCoachAssessment;
use App\Models\EnglishCoachAssessmentItem;
use App\Models\EnglishCoachLesson;
use App\Models\EnglishCoachProfile;
use App\Models\EnglishCoachTrack;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class EnglishCoachAdminController extends Controller
{
    public function index(): Response
    {
        $tracks = EnglishCoachTrack::with(['lessons' => fn ($q) => $q->orderBy('lesson_number')])
            ->orderBy('sort_order')
            ->get();

        $assessmentItems = EnglishCoachAssessmentItem::orderBy('sort_order')->get();

        $stats = [
            'learners_count' => EnglishCoachProfile::count(),
            'completed_assessments' => EnglishCoachAssessment::where('status', 'completed')->count(),
            'published_lessons' => EnglishCoachLesson::where('status', 'published')->count(),
            'tracks_count' => $tracks->count(),
        ];

        return Inertia::render('Admin/EnglishCoach/Index', [
            'tracks' => $tracks,
            'assessmentItems' => $assessmentItems,
            'stats' => $stats,
        ]);
    }

    public function storeLesson(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'track_id' => 'required|exists:english_coach_tracks,id',
            'title' => 'required|string|max:160',
            'difficulty' => 'required|in:beginner,elementary,intermediate,advanced',
            'lesson_type' => 'required|in:business_chat,listening,speaking,roleplay',
            'estimated_minutes' => 'required|integer|min:2|max:30',
            'situation_brief' => 'required|string',
            'client_prompt_text' => 'required|string',
            'key_phrases' => 'nullable|string',
        ]);

        $nextNumber = ((int) EnglishCoachLesson::where('track_id', $validated['track_id'])->max('lesson_number')) + 1;
        $slugBase = Str::slug($validated['title']);
        $slug = $slugBase;
        $counter = 1;
        while (EnglishCoachLesson::where('slug', $slug)->exists()) {
            $slug = $slugBase . '-' . $counter++;
        }

        $phrases = array_values(array_filter(array_map(
            'trim',
            explode("\n", (string) ($validated['key_phrases'] ?? ''))
        )));

        EnglishCoachLesson::create([
            'track_id' => $validated['track_id'],
            'lesson_number' => $nextNumber,
            'slug' => $slug,
            'title' => $validated['title'],
            'difficulty' => $validated['difficulty'],
            'lesson_type' => $validated['lesson_type'],
            'estimated_minutes' => $validated['estimated_minutes'],
            'situation_brief' => $validated['situation_brief'],
            'client_prompt_text' => $validated['client_prompt_text'],
            'key_phrases_json' => $phrases,
            'status' => 'published',
        ]);

        return redirect()->back()->with('success', 'Lesson Synbarra Speak berhasil ditambahkan.');
    }

    public function toggleLessonStatus(EnglishCoachLesson $lesson): RedirectResponse
    {
        $nextStatus = $lesson->status === 'published' ? 'draft' : 'published';
        $lesson->update(['status' => $nextStatus]);

        return redirect()->back()->with('success', "Status lesson diperbarui menjadi {$nextStatus}.");
    }
}
