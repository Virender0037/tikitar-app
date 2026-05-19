<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    protected function schedule(Schedule $schedule): void
    {
        // Optional probe job so you can see scheduler is alive in logs
        $schedule->command('inspire')
            ->everyMinute()
            ->timezone('Asia/Kolkata')
            ->name('probe:inspire');

        $schedule->command('notifications:run')
            ->everyMinute()
            ->timezone('Asia/Kolkata')
            ->name('admin-notifications:run')
            ->withoutOverlapping();

        $schedule->command('meetings:send-weekly-target-alerts')
			->weeklyOn(6, '20:00') // 6 = Saturday
			->timezone('Asia/Kolkata')
			->name('weekly-target-alerts');
    }

    protected function commands(): void
    {
        $this->load(__DIR__ . '/Commands');
        require base_path('routes/console.php');
    }
}
