<?php

namespace App\Models\Growth;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = ['user_id', 'type', 'local_date', 'scheduled_at', 'read_at', 'notified_at', 'push_status'];
    protected $casts = ['scheduled_at' => 'datetime'];

    public function isTest(): bool
    {
        return str_starts_with($this->type, 'test-');
    }
}