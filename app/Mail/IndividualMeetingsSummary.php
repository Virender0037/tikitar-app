<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use App\Models\User;

class IndividualMeetingsSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public Collection $meetings,
        public Carbon $start,
        public Carbon $end,
        public string $tz = 'Asia/Kolkata',
        public string $label = 'Daily'
    ) {}

    /*public function build()
    {
        return $this->subject("{$this->label} Report — Your Meetings ({$this->user->name})")
            ->view('emails.individual_meetings_summary');
    }*/
	public function build()
	{
		$companyName = $this->user->company?->name ?? 'Company';

		return $this->subject("{$companyName} — {$this->label} Report — Your Meetings ({$this->user->name})")
			->view('emails.individual_meetings_summary');
	}
}
