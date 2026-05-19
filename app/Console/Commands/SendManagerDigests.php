<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use App\Models\User;
use App\Models\Meeting;
use App\Mail\TeamScheduleSummary;

class SendManagerDigests extends Command
{
    protected $signature = 'meetings:send-manager-digests {--manager-id=} {--force}';
    protected $description = 'Send manager (hierarchy) digests for daily/weekly/monthly at 8 PM IST.';

    public function handle(): int
    {
        $tz     = 'Asia/Kolkata';
        $nowIst = now($tz);

        // Managers = user ids that appear as reporting_to
        $query = User::query()
            ->whereIn('id', function ($q) {
                $q->select('reporting_to')
                    ->from('users')
                    ->whereNotNull('reporting_to');
            })
            ->where(function ($q) {
                $q->whereJsonContains('email_reports', 'daily')
                    ->orWhereJsonContains('email_reports', 'weekly')
                    ->orWhereJsonContains('email_reports', 'monthly');
            });

        if ($id = $this->option('manager-id')) {
            $query->where('id', $id);
        }

        $managers = $query->get();
        Log::info("[MGR-DIGEST] candidates=" . $managers->count() . " @ " . $nowIst->toDateTimeString());

        foreach ($managers as $manager) {
            if (!filled($manager->email)) {
                Log::info("[MGR-DIGEST] skip {$manager->id} ({$manager->name}) — no email");
                continue;
            }

            // Normalize email_reports
            $raw = $manager->email_reports;
            if (is_string($raw)) {
                $raw = json_decode($raw, true) ?: [];
            }
            $freqs = collect($raw);
            $due   = collect();

            // Daily: Mon–Sat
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
                Log::info("[MGR-DIGEST] {$manager->id} no due freqs today");
                continue;
            }

            // Subtree user ids (manager + all descendants)
            $subtreeIds   = $this->descendants($manager->id)->prepend($manager->id)->unique()->values();
            $teamMembers  = User::whereIn('id', $subtreeIds)->get();

            foreach ($due as $freq) {
                if ($freq === 'daily') {
                    $startIst = $nowIst->clone()->startOfDay();
                    $endIst   = $nowIst->clone()->endOfDay();
                    $label    = 'Daily';
                } elseif ($freq === 'weekly') {
                    // previous Mon–Sat, sending on Sunday
                    $endIst   = $nowIst->clone()->subDay()->endOfDay();
                    $startIst = $nowIst->clone()->subDays(6)->startOfDay();
                    $label    = 'Weekly';
                } else { // monthly
                    $startIst = $nowIst->clone()->startOfMonth()->startOfDay();
                    $endIst   = $nowIst->clone()->endOfDay();
                    $label    = 'Monthly';
                }

                $cacheKey = "mgr_digest:{$manager->id}:{$freq}:" . $startIst->toDateString();
                if (Cache::get($cacheKey, false) && !$this->option('force')) {
                    Log::info("[MGR-DIGEST] already sent {$freq} to {$manager->id} ({$manager->email})");
                    continue;
                }

                $startUtc = $startIst->copy()->setTimezone('UTC');
                $endUtc = $endIst->copy()->setTimezone('UTC');

                $meetings = Meeting::query()
                    ->whereIn('user_id', $subtreeIds)
                    ->whereBetween('meeting_date', [$startUtc, $endUtc])
                    ->with(['user', 'client', 'clientcontact', 'clientcontactify'])
                    ->orderBy('meeting_date')
                    ->get();

                try {
                    Mail::mailer('smtp')->to($manager->email)->send(
                        new TeamScheduleSummary(
                            $manager,
                            $meetings,
                            $teamMembers,
                            $startIst,
                            $endIst,
                            $tz,
                            $label
                        )
                    );

                    Cache::put($cacheKey, true, $nowIst->clone()->addHours(30));
                    Log::info("[MGR-DIGEST] sent {$freq} to {$manager->id} <{$manager->email}> count={$meetings->count()}");
                } catch (\Throwable $e) {
                    Log::error("[MGR-DIGEST] FAIL {$freq} to {$manager->id} <{$manager->email}>: " . $e->getMessage());
                }
            }
        }

        $this->info('Manager digests done.');
        return self::SUCCESS;
    }

    private function descendants(int $rootId)
    {
        $all      = collect();
        $frontier = collect([$rootId]);

        while ($frontier->isNotEmpty()) {
            $children = User::query()
                ->whereIn('reporting_to', $frontier->values())
                ->pluck('id');

            $children = $children->diff($all)->diff($frontier);
            if ($children->isEmpty()) {
                break;
            }

            $all      = $all->merge($children);
            $frontier = $children;
        }

        return $all->values();
    }

    private function isLastSundayOfMonth(Carbon $date): bool
    {
        if (!$date->isSunday()) {
            return false;
        }
        return $date->copy()->addDays(7)->month !== $date->month;
    }
}
