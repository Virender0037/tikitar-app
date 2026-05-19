<?php

use Illuminate\Support\Facades\Schedule;

/**
 * INDIVIDUAL IC digests (daily/weekly/monthly)
 * - Daily: Mon–Sat at 20:00 IST
 * - Weekly: Sunday at 20:00 IST
 * - Monthly: last Sunday of the month at 20:00 IST
 *   (all logic enforced inside the command)
 */
Schedule::command('meetings:send-individual-digests')
    ->dailyAt('20:00')
    ->timezone('Asia/Kolkata')
    ->name('meetings:individual-digests')
    ->withoutOverlapping()
    ->onOneServer();

/**
 * MANAGER hierarchy digests (daily/weekly/monthly)
 * - Same timing rules as above
 * - ONE email per manager for their subtree
 */
Schedule::command('meetings:send-manager-digests')
    ->dailyAt('20:00')
    ->timezone('Asia/Kolkata')
    ->name('meetings:manager-digests')
    ->withoutOverlapping()
    ->onOneServer();
