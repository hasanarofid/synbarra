<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Task extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'goal_id',
        'milestone_id',
        'title',
        'description',
        'start_date',
        'due_date',
        'priority',
        'status',
        'estimated_duration',
        'actual_duration',
        'completion_date',
        'is_priority_focus',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'estimated_duration' => 'integer',
            'actual_duration' => 'integer',
            'completion_date' => 'datetime',
            'is_priority_focus' => 'boolean',
        ];
    }

    public function planItems(): HasMany
    {
        return $this->hasMany(DailyPlanItem::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }

    public function milestone(): BelongsTo
    {
        return $this->belongsTo(Milestone::class);
    }
}
