<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class AccountApproved extends Mailable
{
    use Queueable, SerializesModels;

    public const LINK_VALID_DAYS = 3;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Your account is approved');
    }

    public function content(): Content
    {
        return new Content(
            markdown: 'mail.account-approved',
            with: [
                'days' => self::LINK_VALID_DAYS,
                'url' => URL::temporarySignedRoute(
                    'password.setup',
                    now()->addDays(self::LINK_VALID_DAYS),
                    ['user' => $this->user->id],
                ),
            ],
        );
    }
}
