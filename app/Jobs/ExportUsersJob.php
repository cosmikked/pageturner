<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Services\UserExportService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExportUsersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $exportLogId
    ) {
    }

    public function handle(UserExportService $userExportService): void
    {
        $exportLog = ExportLog::findOrFail($this->exportLogId);

        $userExportService->storeExport($exportLog);
    }

    public function failed(?Exception $exception): void
    {
        $exportLog = ExportLog::find($this->exportLogId);

        if (! $exportLog) {
            return;
        }

        app(UserExportService::class)->markAsFailed(
            $exportLog,
            $exception?->getMessage() ?? 'User export job failed.'
        );
    }
}
