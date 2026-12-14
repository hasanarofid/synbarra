<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnglishCoachProfile extends Model
{
    protected $fillable = [
        'user_id',
        'english_level',
        'learning_goal',
        'daily_target_minutes',
        'feedback_language',
        'preferred_accent',
        'onboarding_completed_at',
    ];

    protected function casts(): array
    {
        return [
            'daily_target_minutes' => 'integer',
            'onboarding_completed_at' => 'datetime',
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
