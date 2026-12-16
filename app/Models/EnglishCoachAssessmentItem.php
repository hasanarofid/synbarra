<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EnglishCoachAssessmentItem extends Model
{
    protected $fillable = [
        'module_type',
        'title',
        'prompt_text',
        'question_text',
        'audio_url',
        'context_role',
        'expected_criteria',
        'options',
        'correct_answer',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'expected_criteria' => 'array',
            'options' => 'array',
            'sort_order' => 'integer',
            'is_active' => 'boolean',
        ];
    }
}
