<?php

namespace App\Console\Commands;

use App\Models\Growth\NotificationLog;
use App\Models\Growth\DailyPlan;
use App\Models\Growth\Review;
use App\Models\Growth\UserReminder;
use App\Services\Growth\WebPush;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Throwable;

class SendGrowthReminders extends Command
{
    protected $signature = 'growth:reminders';
    protected $description = 'Create due Personal Growth reminders once per local day.';

    public function handle(WebPush $push): int
    {
        $now = Carbon::now('UTC')->startOfMinute();
        NotificationLog::where('push_status', 'queued')->where('scheduled_at', '<=', $now)
            ->chunkById(100, function ($logs) use ($now, $push) {
                foreach ($logs as $log) {
                    $expired = $log->scheduled_at->lt($now->copy()->subMinutes(5));
                    $claimed = NotificationLog::whereKey($log->id)->where('push_status', 'queued')
                        ->update(['push_status' => $expired ? 'expired' : 'sending']);
                    if ($claimed && ! $expired) {
                        $this->deliver($push, $log, UserReminder::where('user_id', $log->user_id)->first());
                    }
                }
            });
        UserReminder::chunkById(100, function ($users) use ($now, $push) {
            foreach ($users as $user) {
                $local = $now->copy()->setTimezone($user->timezone);
                foreach ($user->schedules as $type => $schedule) {
                    if (! $schedule['enabled'] || ! in_array($local->dayOfWeekIso, $schedule['days'])) continue;
                    $due = $local->copy()->setTimeFromTimeString($schedule['time']);
                    if ($due->gt($local) || $due->lt($local->copy()->subMinutes(5))) continue;
                    if ($type === 'morning' && DailyPlan::where('user_id', $user->user_id)
                        ->where('plan_date', $local->toDateString())->whereHas('items')->exists()) continue;
                    if ($type === 'weekly_review' && Review::where('user_id', $user->user_id)->where('review_type', 'weekly')
                        ->where('period_start', $local->copy()->startOfWeek()->toDateString())->exists()) continue;
                    $log = NotificationLog::firstOrCreate([
                        'user_id' => $user->user_id, 'type' => $type, 'local_date' => $local->toDateString(),
                    ], ['scheduled_at' => $due->utc(), 'push_status' => 'sending']);
                    if ($log->wasRecentlyCreated) $this->deliver($push, $log, $user);
                }
            }
        });
        return self::SUCCESS;
    }

    private function deliver(WebPush $push, NotificationLog $log, ?UserReminder $user): void
    {
        try {
            if (! $user?->subscription || ! config('services.growth_push.public_key') || ! config('services.growth_push.private_key')) {
                $log->update(['push_status' => 'in_app']);
                return;
            }
            $status = $push->send($user->subscription, $log->id);
            if (in_array($status, [404, 410])) $user->update(['subscription' => null]);
            $log->update(['push_status' => $status >= 200 && $status < 300 ? 'accepted' : 'failed']);
        } catch (Throwable $e) {
            $log->update(['push_status' => 'failed']);
            $this->warn('Push failed for notification '.$log->id);
        }
    }
}