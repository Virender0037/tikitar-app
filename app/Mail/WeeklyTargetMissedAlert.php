<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use App\Models\User;

class WeeklyTargetMissedAlert extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Carbon $start,
        public Carbon $end,
        public string $tz,
        public int $weeklyTarget,
        public int $actualMeetings,
        public int $shortBy
    ) {}

    public function build()
    {
        return $this->subject("Weekly Target Missed — {$this->user->name}")
            ->view('emails.weekly_target_missed_alert');
    }
}
