<?php

namespace App\Console\Commands;

use App\Jobs\SendAdminNotificationJob;
use App\Models\AdminNotification;
use Carbon\Carbon;
use Illuminate\Console\Command;

class RunAdminNotifications extends Command
{
    protected $signature = 'notifications:run';
    protected $description = 'Dispatch due admin notifications';

    public function handle(): int
    {
        $now = now();

        // 1) One-time scheduled (and immediate because immediate sets scheduled_at=now)
        $dueOnce = AdminNotification::query()
            ->where('status', 'scheduled')
            ->where('send_once', true)
            ->whereNotNull('scheduled_at')
            ->where('scheduled_at', '<=', $now)
            ->get();

        foreach ($dueOnce as $n) {
            SendAdminNotificationJob::dispatch($n->id);
        }

        // 2) Recurring daily — exclude Sundays only
        if ($now->isSunday()) {
            return self::SUCCESS;
        }

        $recurring = AdminNotification::query()
            ->where('status', 'scheduled')
            ->where('send_once', false)
            ->where('recurring_daily', true)
            ->whereNotNull('recurring_time')
            ->get();

        foreach ($recurring as $n) {
            // Determine today's run time
            $targetTime = Carbon::parse($now->format('Y-m-d') . ' ' . $n->recurring_time);

            // Run window: target time to +5 minutes
            if (!$now->between($targetTime, $targetTime->copy()->addMinutes(5))) {
                continue;
            }

            // Avoid double send in the same day
            if ($n->last_sent_at && $n->last_sent_at->isSameDay($now)) {
                continue;
            }

            SendAdminNotificationJob::dispatch($n->id);
        }

        return self::SUCCESS;
    }
}
