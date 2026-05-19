<?php

namespace App\Services;

use App\Models\Meeting;
use App\Models\User;
use Carbon\Carbon;

class MeetingStatsService
{
    /**
     * Previous working day (skip Sunday only).
     * So on Monday, it returns Saturday.
     */
    private function previousWorkingDay(Carbon $asOf): Carbon
    {
        $d = $asOf->copy()->subDay()->startOfDay();
        while ($d->isSunday()) {
            $d->subDay();
        }
        return $d;
    }

    /**
     * Count Sundays in an inclusive date range (day granularity).
     */
    private function countSundays(Carbon $start, Carbon $end): int
    {
        $sundays = 0;
        $cursor = $start->copy()->startOfDay();
        $endDay = $end->copy()->startOfDay();

        while ($cursor->lte($endDay)) {
            if ($cursor->isSunday()) {
                $sundays++;
            }
            $cursor->addDay();
        }

        return $sundays;
    }

    public function statsForUser(User $user, ?Carbon $asOf = null): array
    {
        $asOf ??= now();

        $base = Meeting::query()->where('user_id', $user->id);

        // {today_count}: start of today till now
        $todayStart = $asOf->copy()->startOfDay();
        $todayCount = (clone $base)->whereBetween('meeting_date', [$todayStart, $asOf])->count();

        // {yesterday_count}: previous working day (skip Sunday)
        $prevWorkDay = $this->previousWorkingDay($asOf);
        $prevStart = $prevWorkDay->copy()->startOfDay();
        $prevEnd   = $prevWorkDay->copy()->endOfDay();
        $yesterdayCount = (clone $base)->whereBetween('meeting_date', [$prevStart, $prevEnd])->count();

        /**
         * {last_week}: previous calendar week Mon–Sat total
         * (exclude Sunday)
         */
        $thisWeekMon = $asOf->copy()->startOfWeek(Carbon::MONDAY)->startOfDay();
        $prevWeekMon = $thisWeekMon->copy()->subWeek();                  // previous Monday
        $prevWeekSat = $prevWeekMon->copy()->addDays(5)->endOfDay();     // previous Saturday end

        $lastWeekCount = (clone $base)
            ->whereBetween('meeting_date', [$prevWeekMon, $prevWeekSat])
            ->count();

        /**
         * {last_month}: previous calendar month total (full month)
         * (unchanged from earlier recommendation)
         */
        $prevMonthStart = $asOf->copy()->subMonthNoOverflow()->startOfMonth()->startOfDay();
        $prevMonthEnd   = $asOf->copy()->subMonthNoOverflow()->endOfMonth()->endOfDay();

        $lastMonthCount = (clone $base)
            ->whereBetween('meeting_date', [$prevMonthStart, $prevMonthEnd])
            ->count();

        /**
         * {avg_7_days}: (total meetings in last 6 days) / 6, excluding Sunday.
         * We take a rolling 6-day inclusive window: today + previous 5 days.
         * Exclude Sundays from the count, divisor stays 6 as per your rule.
         */
        $sixDayStart = $asOf->copy()->subDays(5)->startOfDay();
        $last6CountExSun = (clone $base)
            ->whereBetween('meeting_date', [$sixDayStart, $asOf])
            ->whereRaw('DAYOFWEEK(meeting_date) != 1') // MySQL: 1 = Sunday
            ->count();

        $avg7 = round($last6CountExSun / 6, 2);

        /**
         * {avg_30_days}: (total meetings in last 30 days excluding Sundays) / (30 - Sundays_in_range)
         */
        $thirtyStart = $asOf->copy()->subDays(29)->startOfDay(); // inclusive 30-day window
        $thirtyEnd   = $asOf->copy();

        $count30ExSun = (clone $base)
            ->whereBetween('meeting_date', [$thirtyStart, $thirtyEnd])
            ->whereRaw('DAYOFWEEK(meeting_date) != 1')
            ->count();

        $sundays = $this->countSundays($thirtyStart, $thirtyEnd);
        $workingDays = max(1, 30 - $sundays);

        $avg30 = round($count30ExSun / $workingDays, 2);

        // {previous_meeting}
        $previousMeeting = (clone $base)
            ->where('meeting_date', '<', $asOf)
            ->orderByDesc('meeting_date')
            ->first();

        // {total_meetings}: all-time total
        $totalMeetings = (clone $base)->count();

        return [
            'name' => $user->name,
            'total_meetings' => $totalMeetings,
            'today_count' => $todayCount,
            'yesterday_count' => $yesterdayCount,
            'previous_meeting' => $previousMeeting
			? Carbon::parse($previousMeeting->meeting_date)->toDateTimeString()
			: '',
            'last_week' => $lastWeekCount,
            'last_month' => $lastMonthCount,
            'avg_7_days' => $avg7,
            'avg_30_days' => $avg30,
        ];
    }
}
