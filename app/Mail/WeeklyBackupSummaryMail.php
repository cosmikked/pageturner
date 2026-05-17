<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class WeeklyBackupSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly array $summary
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Weekly Backup Summary - '.$this->summary['period_label']
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.weekly-backup-summary'
        );
    }

    public function attachments(): array
    {
        return [];
    }
}
