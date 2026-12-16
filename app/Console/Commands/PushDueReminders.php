<?php

namespace App\Console\Commands;

use App\Models\FocusAlarm;
use App\Models\PushSubscription;
use App\Models\Todo;
use App\Services\Push\WebPushSender;
use Closure;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PushDueReminders extends Command
{
    protected $signature = 'reminders:push-due';

    protected $description = 'Send Web Push notifications for due to-do reminders and finished Focus phases';

    public function handle(WebPushSender $sender): int
    {
        if (! $sender->available()) {
            $this->error('Web Push is unavailable.');

            return self::FAILURE;
        }

        Cache::lock('reminders:push-due', 120)->get(fn () => $this->deliver($sender));

        return self::SUCCESS;
    }

    private function deliver(WebPushSender $sender): void
    {
        // Leave time for one last reminder's device requests within a 30-second scheduler call.
        $deadline = hrtime(true) + 5_000_000_000;
        $reminders = Todo::dueReminders()
            ->whereNull('reminder_pushed_at')
            ->where('remind_at', '>=', now()->subMinutes(Todo::PUSH_WITHIN_MINUTES))
            ->whereHas('user.pushSubscriptions', fn (Builder $devices) => $devices->active())
            ->get();

        foreach ($reminders as $reminder) {
            if (hrtime(true) >= $deadline) {
                break;
            }

            // Compare the scheduled time as well as eligibility in case the to-do was edited
            // after selection. Claim before network delivery so it cannot be sent twice.
            $claimed = $this->scheduledOccurrence($reminder)
                ->whereNull('reminder_pushed_at')
                ->toBase()
                ->update(['reminder_pushed_at' => now()]);

            if ($claimed) {
                $this->sendToDevices($sender, $reminder->user_id, fn () => $this->reminderPayload($reminder));
            }
        }

        $this->deliverFocusAlarms($sender, $deadline);
    }

    /** Focus countdown phases that ended while the app was closed. */
    private function deliverFocusAlarms(WebPushSender $sender, int $deadline): void
    {
        $alarms = FocusAlarm::due()
            ->whereHas('user.pushSubscriptions', fn (Builder $devices) => $devices->active())
            ->get();

        foreach ($alarms as $alarm) {
            if (hrtime(true) >= $deadline) {
                break;
            }

            // Claim this exact phase before network delivery, so an update in between wins.
            $claimed = $this->scheduledAlarm($alarm)->whereNull('pushed_at')->toBase()->update(['pushed_at' => now()]);

            if ($claimed) {
                $this->sendToDevices($sender, $alarm->user_id, fn () => $this->focusPayload($alarm));
            }
        }
    }

    /** @return Builder<FocusAlarm> */
    private function scheduledAlarm(FocusAlarm $alarm): Builder
    {
        return FocusAlarm::whereKey($alarm->user_id)
            ->where('session_id', $alarm->session_id)
            ->where('revision', $alarm->revision)
            ->where('ends_at', $alarm->getRawOriginal('ends_at'));
    }

    /** @return array<string, string>|null */
    private function reminderPayload(Todo $reminder): ?array
    {
        $title = $this->scheduledOccurrence($reminder)->whereNotNull('reminder_pushed_at')->value('title');

        return is_string($title) ? [
            'type' => 'reminder',
            'todo_id' => $reminder->id,
            'title' => $title,
            'body' => __('push.reminder_body'),
            'url' => '/today',
        ] : null;
    }

    /** @return array<string, string>|null */
    private function focusPayload(FocusAlarm $alarm): ?array
    {
        if (! $this->scheduledAlarm($alarm)->whereNotNull('pushed_at')->exists()) {
            return null;
        }

        return [
            'type' => 'focus_end',
            'phase' => $alarm->phase,
            'title' => __("push.focus_end.{$alarm->phase}.title"),
            'body' => __("push.focus_end.{$alarm->phase}.body"),
            'url' => '/focus',
        ];
    }

    /** @return Builder<Todo> */
    private function scheduledOccurrence(Todo $reminder): Builder
    {
        return Todo::eligibleReminders()->whereKey($reminder->id)
            ->where('remind_at', $reminder->getRawOriginal('remind_at'));
    }

    /**
     * Sends to each of the user's devices while the claim still holds.
     *
     * @param  Closure(): (array<string, string>|null)  $payload  null once the claim was cleared
     */
    private function sendToDevices(WebPushSender $sender, string $userId, Closure $payload): void
    {
        $devices = PushSubscription::active()->where('user_id', $userId);
        $deviceIds = (clone $devices)->orderBy('id')->pluck('id');

        foreach ($deviceIds as $id) {
            $message = $payload();
            if ($message === null) {
                break;
            }

            // A device can sign out while another push request is in flight.
            $device = (clone $devices)->whereKey($id)->first();
            if (! $device) {
                continue;
            }

            $status = $sender->send($device, $message);
            $gone = in_array($status, [404, 410], true);
            if (! $gone && ($status === null || $status < 200 || $status >= 300)) {
                Log::warning('Web Push delivery failed.', ['status' => $status]);

                continue;
            }

            // Apply the result only to the registration that made the request.
            $registration = PushSubscription::whereKey($device->id)
                ->where('personal_access_token_id', $device->personal_access_token_id)
                ->where('public_key', $device->public_key)
                ->where('auth_token', $device->auth_token)
                ->where('content_encoding', $device->content_encoding);

            try {
                if ($gone) {
                    $registration->delete();
                } else {
                    $registration->update(['last_used_at' => now()]);
                }
            } catch (QueryException) {
                Log::warning('Web Push delivery result could not be recorded.');
            }
        }
    }
}
