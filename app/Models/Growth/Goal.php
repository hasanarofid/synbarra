<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Goal extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'vision_id',
        'mandala_area_id',
        'parent_goal_id',
        'title',
        'description',
        'period_type',
        'goal_type',
        'progress_mode',
        'start_date',
        'due_date',
        'target_value',
        'current_value',
        'unit',
        'progress_percentage',
        'priority',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date:Y-m-d',
            'due_date' => 'date:Y-m-d',
            'target_value' => 'float',
            'current_value' => 'float',
            'progress_percentage' => 'float',
        ];
    }

    public function mandalaAction(?string $note = null): array
    {
        return [
            'goal_id' => $this->id,
            'title' => $this->title,
            'progress' => $this->progress_percentage,
            'note' => $note,
        ];
    }

    public function isMandalaAction(): bool
    {
        return in_array($this->id, $this->mandalaArea?->actionGoalIds() ?? [], true);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vision(): BelongsTo
    {
        return $this->belongsTo(Vision::class);
    }

    public function mandalaArea(): BelongsTo
    {
        return $this->belongsTo(MandalaArea::class);
    }

    public function parentGoal(): BelongsTo
    {
        return $this->belongsTo(Goal::class, 'parent_goal_id');
    }

    public function subGoals(): HasMany
    {
        return $this->hasMany(Goal::class, 'parent_goal_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class)->orderBy('sort_order');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class);
    }

    public function progressLogs(): HasMany
    {
        return $this->hasMany(ProgressLog::class)->orderByDesc('logged_at');
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class, 'related_goal_id');
    }
}
