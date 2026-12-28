<?php

namespace App\Mail\Member1_Rifaat;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class LifePulseAlertMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $alertTitle,
        public string $alertMessage,
        public string $category = 'system',
        public string $severity = 'info',
        public ?string $actionUrl = null,
        public ?string $actionLabel = null,
        public ?string $declineUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        $prefix = $this->severity === 'critical' ? '[CRITICAL] ' : '';

        return new Envelope(
            subject: "{$prefix}LifePulse: {$this->alertTitle}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'member1_rifaat.emails.alert',
        );
    }
}
