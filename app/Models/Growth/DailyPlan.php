<?php

namespace App\Models\Growth;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DailyPlan extends Model
{
    protected $fillable = ['user_id', 'plan_date', 'notes'];

    public function items(): HasMany
    {
        return $this->hasMany(DailyPlanItem::class);
    }
}