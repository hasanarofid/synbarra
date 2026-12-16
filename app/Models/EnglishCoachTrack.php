<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EnglishCoachTrack extends Model
{
    protected $fillable = [
        'code',
        'slug',
        'title',
        'subtitle',
        'target_skill',
        'sort_order',
        'is_published',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function lessons(): HasMany
    {
        return $this->hasMany(EnglishCoachLesson::class, 'track_id')->orderBy('lesson_number');
    }
}
