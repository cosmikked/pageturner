<?php

namespace App\Jobs;

use App\Models\ImportLog;
use App\Services\BookImportService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ImportBooksJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $importLogId
    ) {
    }

    public function handle(BookImportService $bookImportService): void
    {
        $importLog = ImportLog::findOrFail($this->importLogId);

        $bookImportService->process($importLog);
    }

    public function failed(?Exception $exception): void
    {
        $importLog = ImportLog::find($this->importLogId);

        if (! $importLog) {
            return;
        }

        app(BookImportService::class)->markAsFailed($importLog, $exception?->getMessage() ?? 'Import job failed.');
    }
}
