<?php

namespace App\Models\Growth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyPlanItem extends Model
{
    protected $fillable = ['task_id', 'title', 'mit_slot', 'priority', 'estimated_duration', 'actual_duration', 'notes', 'obstacles', 'completed_at', 'rescheduled_to'];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(DailyPlan::class, 'daily_plan_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }
}