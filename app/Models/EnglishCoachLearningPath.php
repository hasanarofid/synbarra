<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnglishCoachLearningPath extends Model
{
    protected $fillable = [
        'user_id',
        'priority_rank',
        'focus_skill',
        'track_id',
        'recommended_lesson_id',
        'reason_text',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'priority_rank' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachTrack::class, 'track_id');
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachLesson::class, 'recommended_lesson_id');
    }
}
