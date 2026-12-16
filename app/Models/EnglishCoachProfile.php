<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnglishCoachProfile extends Model
{
    protected $fillable = [
        'user_id',
        'english_level',
        'business_writing_score',
        'business_writing_level',
        'listening_score',
        'listening_level',
        'speaking_score',
        'speaking_level',
        'vocabulary_score',
        'vocabulary_level',
        'learning_goal',
        'daily_target_minutes',
        'feedback_language',
        'preferred_accent',
        'onboarding_completed_at',
        'last_assessed_at',
    ];

    protected function casts(): array
    {
        return [
            'business_writing_score' => 'integer',
            'listening_score' => 'integer',
            'speaking_score' => 'integer',
            'vocabulary_score' => 'integer',
            'daily_target_minutes' => 'integer',
            'onboarding_completed_at' => 'datetime',
            'last_assessed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isOnboardingCompleted(): bool
    {
        return ! is_null($this->onboarding_completed_at);
    }
}
