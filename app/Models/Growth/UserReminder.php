<?php

namespace App\Models\Growth;

use Illuminate\Database\Eloquent\Model;

class UserReminder extends Model
{
    protected $fillable = ['user_id', 'timezone', 'schedules', 'subscription'];
    protected $hidden = ['subscription'];
    protected $casts = ['schedules' => 'array', 'subscription' => 'encrypted'];

    public const TYPES = [
        'morning' => ['Morning Planning', '07:00'],
        'english' => ['English Practice', '08:00'],
        'deep_work' => ['Deep Work', '09:00'],
        'daily_review' => ['Daily Review', '20:30'],
        'weekly_review' => ['Weekly Review', '19:30'],
    ];

    public static function defaults(): array
    {
        $schedules = [];
        foreach (self::TYPES as $type => [, $time]) {
            $schedules[$type] = ['enabled' => false, 'time' => $time, 'days' => $type === 'weekly_review' ? [7] : range(1, 7)];
        }
        return ['timezone' => 'Asia/Jakarta', 'schedules' => $schedules];
    }

    public static function timezoneFor(int $userId): string
    {
        return self::where('user_id', $userId)->value('timezone') ?? 'Asia/Jakarta';
    }
}