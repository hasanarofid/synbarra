<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HabitLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'habit_id',
        'log_date',
        'status',
        'completed',
        'actual_duration',
        'actual_count',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'log_date' => 'date:Y-m-d',
            'completed' => 'boolean',
            'actual_duration' => 'integer',
            'actual_count' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function habit(): BelongsTo
    {
        return $this->belongsTo(Habit::class);
    }
}
