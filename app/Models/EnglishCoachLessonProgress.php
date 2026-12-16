<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnglishCoachLessonProgress extends Model
{
    protected $table = 'english_coach_lesson_progress';

    protected $fillable = [
        'user_id',
        'lesson_id',
        'status',
        'best_score',
        'attempts_count',
        'last_response_text',
        'last_better_response',
        'completed_at',
    ];

    protected function casts(): array
    {
        return [
            'best_score' => 'integer',
            'attempts_count' => 'integer',
            'completed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachLesson::class, 'lesson_id');
    }
}
