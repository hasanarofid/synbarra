<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgressLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'goal_id',
        'previous_value',
        'new_value',
        'previous_percentage',
        'new_percentage',
        'source',
        'notes',
        'logged_at',
    ];

    protected function casts(): array
    {
        return [
            'previous_value' => 'float',
            'new_value' => 'float',
            'previous_percentage' => 'float',
            'new_percentage' => 'float',
            'logged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function goal(): BelongsTo
    {
        return $this->belongsTo(Goal::class);
    }
}
