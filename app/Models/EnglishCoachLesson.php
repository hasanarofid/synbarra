<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnglishCoachLesson extends Model
{
    protected $fillable = [
        'track_id',
        'lesson_number',
        'slug',
        'title',
        'difficulty',
        'lesson_type',
        'estimated_minutes',
        'situation_brief',
        'client_prompt_text',
        'audio_url',
        'transcript_text',
        'key_phrases_json',
        'ai_system_instruction',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'lesson_number' => 'integer',
            'estimated_minutes' => 'integer',
            'key_phrases_json' => 'array',
        ];
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachTrack::class, 'track_id');
    }

    public function progress(): HasMany
    {
        return $this->hasMany(EnglishCoachLessonProgress::class, 'lesson_id');
    }
}
