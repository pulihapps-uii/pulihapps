<?php

namespace App\Mail;

use App\Models\EmailReminder;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class ControlReminderMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly EmailReminder $reminder,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->reminder->subjek,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.control-reminder',
            text: 'emails.control-reminder-text',
            with: [
                'reminder' => $this->reminder->loadMissing(['patient', 'schedule', 'admin']),
                'facility' => config('pulih.facility'),
            ],
        );
    }
}
