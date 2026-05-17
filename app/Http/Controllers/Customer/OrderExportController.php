<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\OrderHistoryExportRequest;
use App\Jobs\ExportOrdersJob;
use App\Models\ExportLog;
use App\Models\Order;
use App\Services\OrderExportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class OrderExportController extends Controller
{
    public function invoice(Order $order, OrderExportService $orderExportService): BinaryFileResponse
    {
        abort_if(request()->user()->isAdmin(), 404);
        $this->authorize('view', $order);

        $exportLog = $orderExportService->storeInvoice($order, request()->user());

        return $orderExportService->downloadResponse($exportLog);
    }

    public function history(OrderHistoryExportRequest $request, OrderExportService $orderExportService): RedirectResponse|BinaryFileResponse
    {
        abort_if($request->user()->isAdmin(), 404);
        $validated = $request->validated();
        $filters = $orderExportService->normalizeCustomerHistoryFilters($validated);
        $columns = $orderExportService->normalizeColumns(
            $validated['columns'] ?? array_keys(OrderExportService::CUSTOMER_HISTORY_COLUMNS),
            OrderExportService::CUSTOMER_HISTORY_COLUMNS
        );
        $recordCount = $orderExportService->countCustomerHistoryRecords($request->user(), $filters);

        $exportLog = $orderExportService->createLog(
            $request->user()->id,
            OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT,
            $validated['format'],
            $filters,
            $columns,
            $recordCount
        );

        if ($recordCount > OrderExportService::LARGE_EXPORT_THRESHOLD) {
            ExportOrdersJob::dispatch($exportLog->id);

            return redirect()
                ->route('orders.index')
                ->with('success', "Order history export queued for {$recordCount} orders. Download it from your recent exports once it completes.");
        }

        $exportLog = $orderExportService->storeExport($exportLog);

        return $orderExportService->downloadResponse($exportLog);
    }

    public function download(ExportLog $exportLog, OrderExportService $orderExportService): BinaryFileResponse
    {
        abort_if(request()->user()->isAdmin(), 404);
        abort_unless(
            $exportLog->export_type === OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT
                && $exportLog->user_id === request()->user()->id,
            404
        );

        return $orderExportService->downloadResponse($exportLog);
    }
}
