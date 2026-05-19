<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log; 
use App\Models\User;
use App\Models\Meeting;
use App\Mail\TeamCreatedMeetingsSummary;
use App\Mail\CompanyTeamMeetingsSummary;
use Illuminate\Support\Collection;

class SendDailyMeetingSummaries extends Command
{
    protected $signature = 'meetings:send-daily-summaries {--manager-id=} {--manager-email=}';
    protected $description = 'Daily summaries: (1) direct reports -> manager, (2) recursive subtree -> ancestors';

	public function handle(): int
{
    $tz    = 'Asia/Kolkata';
    $today = now($tz)->toDateString();
    $start = now($tz)->startOfDay();
    $end   = now($tz)->endOfDay();
	
    if (now($tz)->isSunday()) {
        Log::info('[MEETINGS] Skipping daily summaries — today is Sunday (' . $today . ')');
        $this->info('⏭️ Skipped Sunday email run');
        return self::SUCCESS;
    }

    Log::info("[MEETINGS] Start summaries for {$today}");

    $manager = $this->resolveManager();
    if (!$manager) {
        $this->error('Manager not found. Use --manager-id= or --manager-email=');
        return self::FAILURE;
    }

    Log::info("Manager ID={$manager->id}, Name={$manager->name}");

    $subtreeUserIds = $this->gatherDescendantIds($manager->id)->prepend($manager->id)->unique();
    $teamMembersSubtree = User::whereIn('id', $subtreeUserIds)->get();

    $startUtc = now($tz)->startOfDay()->format('Y-m-d H:i:s');
    $endUtc   = now($tz)->endOfDay()->format('Y-m-d H:i:s');

	$subtreeMeetingsToday = Meeting::query()
		->whereIn('user_id', $subtreeUserIds)
		->whereBetween('meeting_date', [$startUtc, $endUtc])
		->with(['user', 'client'])
		->get();


    Log::info("Subtree meetings count={$subtreeMeetingsToday->count()} for manager {$manager->id}");

    if (filled($manager->email)) {
        Mail::mailer('smtp')->to($manager->email)->send(
            new \App\Mail\TeamScheduleSummary(
                $manager,
                $subtreeMeetingsToday,
                $teamMembersSubtree,
                $start,
                $end,
                $tz
            )
        );
        Log::info("✅ Sent TeamScheduleSummary to {$manager->email}");
    } else {
        Log::warning("❌ No email for manager {$manager->id}");
    }

    Log::info("[MEETINGS] Done for manager {$manager->id}");
    return self::SUCCESS;
}



    protected function resolveManager(): ?User
    {
        if ($id = $this->option('manager-id')) return User::find($id);
        if ($email = $this->option('manager-email')) return User::where('email', $email)->first();
        return null;
    }

    protected function gatherDescendantIds(int $rootUserId): Collection
    {
        $all = collect();
        $frontier = collect([$rootUserId]);

        while ($frontier->isNotEmpty()) {
            $children = User::query()
                ->whereIn('reporting_to', $frontier->values())
                ->pluck('id');

            $children = $children->diff($all)->diff($frontier);
            if ($children->isEmpty()) break;

            $all = $all->merge($children);
            $frontier = $children;
        }
        return $all->values();
    }

    protected function gatherAncestors(User $user): Collection
    {
        $anc = collect();
        $cur = $user->reportingTo;
        while ($cur) {
            $anc->push($cur);
            $cur = $cur->reportingTo;
        }
        return $anc;
    }
}
