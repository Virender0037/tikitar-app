<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use App\Models\User;

class EmployeeCredentials extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $password;

    public function __construct(User $user, $password)
    {
        $this->user = $user;
        $this->password = $password;
    }

    public function envelope()
    {
        return new Envelope(
            subject: 'Your Employee Account Credentials',
        );
    }

    public function content()
    {
        return new Content(
            view: 'emails.employee-credentials',
        );
    }

    public function attachments()
    {
        return [];
    }
} 