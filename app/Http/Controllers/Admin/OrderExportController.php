<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderExportRequest;
use App\Jobs\ExportOrdersJob;
use App\Models\ExportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\OrderExportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderExportController extends Controller
{
    public function store(
        OrderExportRequest $request,
        OrderExportService $orderExportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse|BinaryFileResponse
    {
        $validated = $request->validated();
        $filters = $orderExportService->normalizeAdminOrderFilters($validated);
        $columns = $orderExportService->normalizeColumns($validated['columns'], OrderExportService::ADMIN_ORDER_COLUMNS);
        $recordCount = $orderExportService->countAdminOrderRecords($filters);

        $exportLog = $orderExportService->createLog(
            $request->user()->id,
            OrderExportService::ADMIN_ORDER_EXPORT,
            $validated['format'],
            $filters,
            $columns,
            $recordCount
        );

        if ($recordCount > OrderExportService::LARGE_EXPORT_THRESHOLD) {
            ExportOrdersJob::dispatch($exportLog->id);
            $notificationService->notifyExportQueued($exportLog);

            return redirect()
                ->route('admin.orders.index')
                ->with('success', "Export queued for {$recordCount} orders. Download it from recent export operations once it completes.");
        }

        $exportLog = $orderExportService->storeExport($exportLog);

        return $orderExportService->downloadResponse($exportLog);
    }

    public function download(ExportLog $exportLog, OrderExportService $orderExportService): BinaryFileResponse
    {
        abort_unless($exportLog->export_type === OrderExportService::ADMIN_ORDER_EXPORT, 404);

        return $orderExportService->downloadResponse($exportLog);
    }
}
