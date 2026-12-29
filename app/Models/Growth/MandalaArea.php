<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class MandalaArea extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'vision_id',
        'name',
        'slug',
        'description',
        'icon',
        'color',
        'priority',
        'position',
        'annual_target',
        'actions',
        'current_progress',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'position' => 'integer',
            'current_progress' => 'float',
            'actions' => 'array',
        ];
    }

    public function actionGoalIds(): array
    {
        return array_column($this->actions ?? [], 'goal_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vision(): BelongsTo
    {
        return $this->belongsTo(Vision::class);
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function habits(): HasMany
    {
        return $this->hasMany(Habit::class);
    }
}
