<?php

namespace App\Models\Growth;

use Illuminate\Database\Eloquent\Model;

class NotificationLog extends Model
{
    protected $fillable = ['user_id', 'type', 'local_date', 'scheduled_at', 'read_at', 'notified_at', 'push_status'];
}