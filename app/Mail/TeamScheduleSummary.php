<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use App\Models\User;

class TeamScheduleSummary extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $manager,
        public Collection $meetings,
        public Collection $teamMembers,
        public Carbon $start,
        public Carbon $end,
        public string $tz = 'Asia/Kolkata',
        public string $label = 'Daily'
    ) {}

    /*public function build()
    {
        return $this->subject("{$this->label} Report — Team Schedule ({$this->manager->name})")
            ->view('emails.team_schedule_summary');
    }*/
	public function build()
	{
		$companyName = $this->manager->company?->name ?? 'Company';

		return $this->subject("{$companyName} — {$this->label} Report — Team Schedule ({$this->manager->name})")
			->view('emails.team_schedule_summary');
	}
}
