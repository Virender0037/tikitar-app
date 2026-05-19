<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TeamCreatedMeetingsSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public $manager,
        public $meetings,
        public $start,
        public $end,
        public $tz,
		public $teamMembers
    ) {}

    public function attachments(): array
    {
        return [];
    }

    public function build()
    {
        return $this->subject('SalesPulse - Daily Report')
            ->view('emails.team_created_summary');
    }
}
