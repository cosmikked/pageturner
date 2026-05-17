<?php

namespace App\Mail;

use App\Models\ExportLog;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class DailySalesReportMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly array $summary,
        public readonly ExportLog $exportLog
    ) {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Daily Sales Report - '.$this->summary['date_label']
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.daily-sales-report'
        );
    }

    public function attachments(): array
    {
        if (! $this->exportLog->output_path || ! Storage::disk($this->exportLog->storage_disk)->exists($this->exportLog->output_path)) {
            return [];
        }

        return [
            Attachment::fromStorageDisk($this->exportLog->storage_disk, $this->exportLog->output_path)
                ->as(basename($this->exportLog->output_path)),
        ];
    }
}
