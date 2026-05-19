<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CompanyTeamMeetingsSummary extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message instance.
     */
    public function __construct(
        public $manager,
        public $meetings,
        public $start,
        public $end,
        public $tz,
		public $teamMembers
    ) {}

    /**
     * Get the message attachments.
     *
     * @return array<int, \Illuminate\Mail\Mailables\Attachment>
     */
    public function attachments(): array
    {
        return [];
    }

    /**
     * Build the message.
     */
    public function build()
    {
        $leaderName = $this->manager->name ?? 'Team';

        return $this->subject('Daily Team Schedule — ' . $leaderName)
            ->view('emails.company_team_summary');
    }
}
