<?php

namespace App\Mail;

use App\Notifications\ActivityNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/** E-mail sent for complaint lifecycle events (submission, assignment, status, comments…). */
class ComplaintUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $recipientName,
        public string $event,
        public array $params,
        public ?string $actionUrl,
    ) {}

    public function envelope(): Envelope
    {
        $text = ActivityNotification::present(['event' => $this->event, 'params' => $this->params]);

        return new Envelope(subject: '['.config('app.name').'] '.$text['title']);
    }

    public function content(): Content
    {
        $text = ActivityNotification::present(['event' => $this->event, 'params' => $this->params]);

        return new Content(
            view: 'mail.activity',
            with: [
                'recipientName' => $this->recipientName,
                'headline' => $text['title'],
                'body' => $text['body'],
                'trackingId' => $this->params['id'] ?? null,
                'actionUrl' => $this->actionUrl,
            ],
        );
    }
}
