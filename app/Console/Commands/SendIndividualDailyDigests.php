<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\Meeting;
use App\Mail\IndividualMeetingsSummary;

class SendIndividualDailyDigests extends Command
{
    protected $signature = 'meetings:send-individual-digests {--user-id=} {--force}';
    protected $description = 'Send IC (individual) digests at 8 PM IST for daily/weekly/monthly based on email_reports.';

    public function handle(): int
    {
        $tz     = 'Asia/Kolkata';
        $nowIst = now($tz);

        $query = User::query()

            ->whereNotIn('id', function ($q) {
                $q->select('reporting_to')
                    ->from('users')
                    ->whereNotNull('reporting_to');
            })

            ->where(function ($q) {
                $q->whereJsonContains('email_reports', 'daily')
                    ->orWhereJsonContains('email_reports', 'weekly')
                    ->orWhereJsonContains('email_reports', 'monthly');
            });

        if ($uid = $this->option('user-id')) {
            $query->where('id', $uid);
        }

        $users = $query->get();
        Log::info("[IC-DIGEST] candidates=" . $users->count() . " @ " . $nowIst->toDateTimeString());

        foreach ($users as $user) {
            if (!filled($user->email)) {
                Log::info("[IC-DIGEST] skip user {$user->id} ({$user->name}) — no email");
                continue;
            }

            $raw = $user->email_reports;
            if (is_string($raw)) {
                $raw = json_decode($raw, true) ?: [];
            }
            $freqs = collect($raw);

            $due = collect();

            // Daily: Mon–Sat only
            if ($freqs->contains('daily') && !$nowIst->isSunday()) {
                $due->push('daily');
            }

            // Weekly: every Sunday
            if ($freqs->contains('weekly') && $nowIst->isSunday()) {
                $due->push('weekly');
            }

            // Monthly: last Sunday of month
            if ($freqs->contains('monthly') && $this->isLastSundayOfMonth($nowIst)) {
                $due->push('monthly');
            }

            if ($due->isEmpty() && !$this->option('force')) {
                Log::info("[IC-DIGEST] {$user->id} has no due freqs today");
                continue;
            }

            foreach ($due as $freq) {
                // 1) Determine reporting window (IST)
                if ($freq === 'daily') {
                    $startIst = $nowIst->clone()->startOfDay();
                    $endIst   = $nowIst->clone()->endOfDay();
                    $label    = 'Daily';
                } elseif ($freq === 'weekly') {
                    // Weekly: last 6 working days (Mon–Sat), send on Sunday
                    $endIst   = $nowIst->clone()->subDay()->endOfDay();       // Saturday
                    $startIst = $nowIst->clone()->subDays(6)->startOfDay();   // Monday
                    $label    = 'Weekly';
                } else { // monthly
                    // Monthly: from 1st of current month until *today* (last Sunday)
                    $startIst = $nowIst->clone()->startOfMonth()->startOfDay();
                    $endIst   = $nowIst->clone()->endOfDay();
                    $label    = 'Monthly';
                }

                $startUtc = $startIst->copy()->setTimezone('UTC');
                $endUtc = $endIst->copy()->setTimezone('UTC');

                // Idempotency key
                $cacheKey = "ic_digest:{$user->id}:{$freq}:" . $startIst->toDateString();
                if (Cache::get($cacheKey, false) && !$this->option('force')) {
                    Log::info("[IC-DIGEST] already sent {$freq} to {$user->id} ({$user->email})");
                    continue;
                }

                // 3) Meetings created by this IC in that window
                $meetings = Meeting::query()
                    ->where('user_id', $user->id)
                    ->whereBetween('meeting_date', [$startUtc, $endUtc])
                    ->with(['client', 'clientcontact', 'clientcontactify'])
                    ->orderBy('meeting_date')
                    ->get();

                try {
                    Mail::mailer('smtp')->to($user->email)->send(
                        new IndividualMeetingsSummary($user, $meetings, $startIst, $endIst, $tz, $label)
                    );

                    Cache::put($cacheKey, true, $nowIst->clone()->addHours(30));
                    Log::info("[IC-DIGEST] sent {$freq} to {$user->id} <{$user->email}> count={$meetings->count()}");
                } catch (\Throwable $e) {
                    Log::error("[IC-DIGEST] FAIL {$freq} to {$user->id} <{$user->email}>: " . $e->getMessage());
                }
            }
        }

        $this->info('IC digests done.');
        return self::SUCCESS;
    }

    private function isLastSundayOfMonth(Carbon $date): bool
    {
        if (!$date->isSunday()) {
            return false;
        }
        // If adding 7 days moves to next month, this Sunday is the last one
        return $date->copy()->addDays(7)->month !== $date->month;
    }
}
