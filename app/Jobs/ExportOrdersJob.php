<?php

namespace App\Jobs;

use App\Models\ExportLog;
use App\Services\OrderExportService;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class ExportOrdersJob implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly int $exportLogId
    ) {
    }

    public function handle(OrderExportService $orderExportService): void
    {
        $exportLog = ExportLog::findOrFail($this->exportLogId);

        $orderExportService->storeExport($exportLog);
    }

    public function failed(?Exception $exception): void
    {
        $exportLog = ExportLog::find($this->exportLogId);

        if (! $exportLog) {
            return;
        }

        app(OrderExportService::class)->markAsFailed(
            $exportLog,
            $exception?->getMessage() ?? 'Order export job failed.'
        );
    }
}
