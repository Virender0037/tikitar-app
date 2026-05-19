<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneAdminNotificationLogs extends Command
{
    protected $signature = 'notifications:prune-logs';
    protected $description = 'Delete admin notification logs older than 7 days';

    public function handle(): int
    {
        $deleted = DB::table('admin_notification_logs')
            ->where('created_at', '<', now()->subDays(7))
            ->delete();

        $this->info("Deleted {$deleted} old admin_notification_logs rows.");
        return self::SUCCESS;
    }
}
