<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class AccountApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public User $user) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '['.config('app.name').'] '.__('app.notifications.events.account_approved.title'));
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.activity',
            with: [
                'recipientName' => $this->user->name,
                'headline' => __('app.notifications.events.account_approved.title'),
                'body' => __('app.notifications.events.account_approved.body'),
                'trackingId' => null,
                'actionUrl' => route('login'),
            ],
        );
    }
}
