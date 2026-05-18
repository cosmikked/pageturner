<?php

namespace App\Mail;

use App\Models\Audit;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CriticalAuditAlertMail extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(
        public Audit $audit,
        public array $diffRows,
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Critical Audit Alert: '.str_replace('_', ' ', $this->audit->event),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'mail.audit.critical-alert',
        );
    }
}
