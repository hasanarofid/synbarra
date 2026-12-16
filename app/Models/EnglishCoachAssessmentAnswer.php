<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnglishCoachAssessmentAnswer extends Model
{
    protected $fillable = [
        'assessment_id',
        'assessment_item_id',
        'user_response_text',
        'ai_score',
        'ai_rubric_json',
    ];

    protected function casts(): array
    {
        return [
            'ai_score' => 'integer',
            'ai_rubric_json' => 'array',
        ];
    }

    public function assessment(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachAssessment::class, 'assessment_id');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(EnglishCoachAssessmentItem::class, 'assessment_item_id');
    }
}
