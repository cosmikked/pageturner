<?php

namespace App\Jobs;

use App\Models\ImportLog;
use App\Services\UserImportService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ImportUsersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $importLogId
    ) {
    }

    public function handle(UserImportService $userImportService): void
    {
        $importLog = ImportLog::findOrFail($this->importLogId);

        $userImportService->process($importLog);
    }

    public function failed(?Exception $exception): void
    {
        $importLog = ImportLog::find($this->importLogId);

        if (! $importLog) {
            return;
        }

        app(UserImportService::class)->markAsFailed(
            $importLog,
            $exception?->getMessage() ?? 'User import job failed.'
        );
    }
}
