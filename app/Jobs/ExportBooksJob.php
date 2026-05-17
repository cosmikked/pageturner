<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Services\BookExportService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExportBooksJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $exportLogId
    ) {
    }

    public function handle(BookExportService $bookExportService): void
    {
        $exportLog = ExportLog::findOrFail($this->exportLogId);

        $bookExportService->storeExport($exportLog);
    }

    public function failed(?Exception $exception): void
    {
        $exportLog = ExportLog::find($this->exportLogId);

        if (! $exportLog) {
            return;
        }

        app(BookExportService::class)->markAsFailed($exportLog, $exception?->getMessage() ?? 'Export job failed.');
    }
}
