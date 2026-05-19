<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Models\User;
use App\Models\Meeting;
use App\Mail\WeeklyTargetMissedAlert;

class SendWeeklyTargetAlerts extends Command
{
    protected $signature = 'meetings:send-weekly-target-alerts {--user-id=} {--force}';
    protected $description = 'Send alert email every Saturday 8 PM IST to users who missed weekly meeting target (meeting_target * 6).';

    public function handle(): int
    {
        $tz     = 'Asia/Kolkata';
        $nowIst = now($tz);

        if (!$this->option('force') && !$nowIst->isSaturday()) {
            $this->info('Today is not Saturday. Use --force to test.');
            return self::SUCCESS;
        }

        $startIst = $nowIst->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $endIst   = $nowIst->copy(); // Saturday 8 PM (current time)

        $startUtc = $startIst->copy()->setTimezone('UTC');
        $endUtc   = $endIst->copy()->setTimezone('UTC');

        $query = User::query()
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->whereNotNull('meeting_target')
            ->where('meeting_target', '>', 0);

        if ($uid = $this->option('user-id')) {
            $query->where('id', $uid);
        }

        $users = $query->get();

        Log::info("[WEEKLY-TARGET] candidates={$users->count()} start={$startIst} end={$endIst}");

        foreach ($users as $user) {
            $weeklyTarget = (int) $user->meeting_target * 6;

            // If weeklyTarget is 0, skip
            if ($weeklyTarget <= 0) {
                continue;
            }

            // Count meetings in that IST week window (based on meeting_date)
            $count = Meeting::query()
                ->where('user_id', $user->id)
                ->whereBetween('meeting_date', [$startUtc, $endUtc])
                ->count();

            // Only notify if missed
            if ($count >= $weeklyTarget) {
                Log::info("[WEEKLY-TARGET] OK user={$user->id} count={$count} target={$weeklyTarget}");
                continue;
            }

            // Avoid re-sending same week's alert (idempotency)
            $weekKey = $startIst->toDateString(); // monday date string
            $cacheKey = "weekly_target_alert:{$user->id}:{$weekKey}";

            if (Cache::get($cacheKey, false) && !$this->option('force')) {
                Log::info("[WEEKLY-TARGET] already sent user={$user->id} week={$weekKey}");
                continue;
            }

            $short = $weeklyTarget - $count;

            try {
                Mail::mailer('smtp')->to($user->email)->send(
                    new WeeklyTargetMissedAlert(
                        user: $user,
                        start: $startIst,
                        end: $endIst,
                        tz: $tz,
                        weeklyTarget: $weeklyTarget,
                        actualMeetings: $count,
                        shortBy: $short
                    )
                );

                Cache::put($cacheKey, true, $nowIst->copy()->addDays(8));
                Log::info("[WEEKLY-TARGET] SENT user={$user->id} count={$count} target={$weeklyTarget} short={$short}");
            } catch (\Throwable $e) {
                Log::error("[WEEKLY-TARGET] FAIL user={$user->id} : " . $e->getMessage());
            }
        }

        $this->info('Weekly target alerts done.');
        return self::SUCCESS;
    }
}
