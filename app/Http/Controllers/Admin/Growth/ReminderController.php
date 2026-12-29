<?php

namespace App\Http\Controllers\Admin\Growth;

use App\Models\Growth\NotificationLog;
use App\Models\Growth\UserReminder;
use App\Services\Growth\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReminderController extends BaseGrowthController
{
    public function update(Request $request): RedirectResponse
    {
        $keys = implode(',', array_keys(UserReminder::TYPES));
        $data = $request->validate([
            'timezone' => ['required', 'timezone', 'max:64'],
            'schedules' => ['required', 'array:'.$keys, 'required_array_keys:'.$keys],
            'schedules.*' => ['array:enabled,time,days'],
            'schedules.*.enabled' => ['required', 'boolean'], 'schedules.*.time' => ['required', 'date_format:H:i'],
            'schedules.*.days' => ['present', 'array', 'max:7'], 'schedules.*.days.*' => ['integer', 'between:1,7'],
        ]);
        foreach ($data['schedules'] as $type => $schedule) {
            if ($schedule['enabled'] && ! $schedule['days']) {
                throw ValidationException::withMessages(['schedules.'.$type.'.days' => 'Pilih hari untuk '.UserReminder::TYPES[$type][0].'.']);
            }
        }
        UserReminder::updateOrCreate(['user_id' => $request->user()->id], $data);
        return back()->with('success', 'Jadwal pengingat tersimpan.');
    }

    public function subscription(Request $request): JsonResponse
    {
        $endpoint = $request->validate(['endpoint' => ['nullable', 'string', 'max:2048']])['endpoint'] ?? null;
        if ($endpoint && (! WebPush::supported($endpoint) || ! config('services.growth_push.public_key') || ! config('services.growth_push.private_key'))) {
            throw ValidationException::withMessages(['endpoint' => 'Web Push tidak tersedia untuk browser ini.']);
        }
        $settings = UserReminder::firstOrCreate(['user_id' => $request->user()->id], UserReminder::defaults());
        $settings->update(['subscription' => $endpoint]);
        return response()->json(['enabled' => (bool) $endpoint]);
    }

    public function testNotification(Request $request): JsonResponse
    {
        $userId = $request->user()->id;
        $due = now()->startOfMinute()->addMinute();
        $log = NotificationLog::firstOrCreate([
            'user_id' => $userId,
            'type' => 'test-'.$due->timestamp,
            'local_date' => $due->copy()->setTimezone(UserReminder::timezoneFor($userId))->toDateString(),
        ], ['scheduled_at' => $due, 'push_status' => 'queued']);

        return response()->json(['id' => $log->id, 'status' => $log->push_status], 202);
    }

    public function index(Request $request): JsonResponse
    {
        $query = NotificationLog::where('user_id', $request->user()->id);
        $logs = (clone $query)->latest('scheduled_at')->latest('id')->limit(30)->get();
        $zone = UserReminder::timezoneFor($request->user()->id);
        return response()->json([
            'unread' => $query->whereNull('read_at')->count(),
            'public_key' => config('services.growth_push.private_key') ? config('services.growth_push.public_key') : null,
            'push_enabled' => UserReminder::where('user_id', $request->user()->id)->whereNotNull('subscription')->exists(),
            'items' => $logs->map(fn ($log) => [
                'id' => $log->id, 'type' => $log->isTest() ? 'test' : $log->type,
                'title' => $log->isTest() ? 'Tes notifikasi' : UserReminder::TYPES[$log->type][0],
                'time' => $log->scheduled_at->copy()->setTimezone($zone)->format('d/m H:i'), 'read' => (bool) $log->read_at,
                'status' => $log->push_status === 'queued' && $log->scheduled_at->lt(now()->subMinutes(5)) ? 'expired' : $log->push_status,
                'browser_claimed' => (bool) $log->notified_at,
                'sound_only' => $log->push_status === 'accepted' && ! $log->read_at && ! $log->notified_at
                    && $log->scheduled_at->betweenIncluded(now()->subMinutes(5), now()),
                'notify' => ! $log->read_at && ! $log->notified_at && in_array($log->push_status, [null, 'failed', 'in_app'], true)
                    && $log->scheduled_at->betweenIncluded(now()->subMinutes(5), now()),
            ]),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function read(NotificationLog $notification): JsonResponse
    {
        $this->authorizeOwnership($notification);
        if (! $notification->read_at) $notification->update(['read_at' => now()]);
        return response()->json(['read' => true]);
    }

    public function claim(Request $request, NotificationLog $notification): JsonResponse
    {
        $this->authorizeOwnership($notification);
        $soundOnly = $request->boolean('sound_only');
        $claimed = NotificationLog::whereKey($notification->id)->whereNull('read_at')->whereNull('notified_at')
            ->when($soundOnly, fn ($q) => $q->where('push_status', 'accepted'),
                fn ($q) => $q->where(fn ($q) => $q->whereNull('push_status')->orWhereIn('push_status', ['failed', 'in_app'])))
            ->whereBetween('scheduled_at', [now()->subMinutes(5), now()])->update(['notified_at' => now()]);
        return response()->json(['claimed' => (bool) $claimed]);
    }
}