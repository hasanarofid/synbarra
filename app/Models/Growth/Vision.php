<?php

namespace App\Models\Growth;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vision extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'year',
        'title',
        'subtitle',
        'description',
        'is_active',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'year' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mandalaAreas(): HasMany
    {
        return $this->hasMany(MandalaArea::class)->orderBy('position');
    }

    public function goals(): HasMany
    {
        return $this->hasMany(Goal::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
