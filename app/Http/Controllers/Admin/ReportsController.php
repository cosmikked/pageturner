<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\FinancialReportExportRequest;
use App\Jobs\ExportOrdersJob;
use App\Models\ExportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\OrderExportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportsController extends Controller
{
    public function index()
    {
        $recentFinancialExports = ExportLog::query()
            ->whereIn('export_type', [
                OrderExportService::FINANCIAL_REVENUE_SUMMARY,
                OrderExportService::SCHEDULED_DAILY_SALES_REPORT,
            ])
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.reports.index', compact('recentFinancialExports'));
    }

    public function exportRevenueSummary(
        FinancialReportExportRequest $request,
        OrderExportService $orderExportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse|BinaryFileResponse {
        $validated = $request->validated();
        $filters = $orderExportService->normalizeFinancialFilters($validated);
        $columns = array_keys(OrderExportService::FINANCIAL_COLUMNS);
        $recordCount = $orderExportService->countFinancialSummaryRecords($filters);

        $exportLog = $orderExportService->createLog(
            $request->user()->id,
            OrderExportService::FINANCIAL_REVENUE_SUMMARY,
            $validated['format'],
            $filters,
            $columns,
            $recordCount
        );

        if ($recordCount > OrderExportService::LARGE_EXPORT_THRESHOLD) {
            ExportOrdersJob::dispatch($exportLog->id);
            $notificationService->notifyExportQueued($exportLog);

            return redirect()
                ->route('admin.reports.index')
                ->with('success', 'Revenue summary queued. Download it from recent report exports once it completes.');
        }

        $exportLog = $orderExportService->storeExport($exportLog);

        return $orderExportService->downloadResponse($exportLog);
    }

    public function download(ExportLog $exportLog, OrderExportService $orderExportService): BinaryFileResponse
    {
        abort_unless(
            in_array($exportLog->export_type, [
                OrderExportService::FINANCIAL_REVENUE_SUMMARY,
                OrderExportService::SCHEDULED_DAILY_SALES_REPORT,
            ], true),
            404
        );

        return $orderExportService->downloadResponse($exportLog);
    }
}
