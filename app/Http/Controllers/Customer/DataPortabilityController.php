<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Customer\DashboardOrderHistoryExportRequest;
use App\Http\Requests\Customer\PersonalDataExportRequest;
use App\Http\Requests\Customer\ReadingHistoryExportRequest;
use App\Models\ExportLog;
use App\Services\CustomerDataPortabilityService;
use App\Services\OrderExportService;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Illuminate\View\View;

class DataPortabilityController extends Controller
{
    public function index(): View
    {
        $user = request()->user();

        $recentPortabilityExports = ExportLog::query()
            ->where('user_id', $user->id)
            ->whereIn('export_type', [
                CustomerDataPortabilityService::PERSONAL_DATA_EXPORT,
                CustomerDataPortabilityService::READING_HISTORY_EXPORT,
                OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT,
            ])
            ->latest()
            ->limit(8)
            ->get();

        return view('customer.data-portability', [
            'recentPortabilityExports' => $recentPortabilityExports,
            'orderHistoryFormats' => ['csv' => 'CSV', 'xlsx' => 'XLSX', 'pdf' => 'PDF'],
            'readingHistoryFormats' => ['csv' => 'CSV', 'xlsx' => 'XLSX', 'pdf' => 'PDF'],
            'readingHistoryActivityTypes' => CustomerDataPortabilityService::READING_HISTORY_ACTIVITY_TYPES,
        ]);
    }

    public function personalData(
        PersonalDataExportRequest $request,
        CustomerDataPortabilityService $customerDataPortabilityService
    ): BinaryFileResponse {
        $exportLog = $customerDataPortabilityService->createLog(
            $request->user()->id,
            CustomerDataPortabilityService::PERSONAL_DATA_EXPORT,
            'json',
            [],
            [],
            1
        );

        $exportLog = $customerDataPortabilityService->storePersonalDataExport($exportLog);

        return $customerDataPortabilityService->downloadResponse($exportLog);
    }

    public function orderHistory(
        DashboardOrderHistoryExportRequest $request,
        OrderExportService $orderExportService
    ): BinaryFileResponse {
        $validated = $request->validated();
        $filters = $orderExportService->normalizeCustomerHistoryFilters($validated);
        $columns = array_keys(OrderExportService::CUSTOMER_HISTORY_COLUMNS);
        $recordCount = $orderExportService->countCustomerHistoryRecords($request->user(), $filters);

        $exportLog = $orderExportService->createLog(
            $request->user()->id,
            OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT,
            $validated['format'],
            $filters,
            $columns,
            $recordCount,
            ['source' => 'dashboard_portability']
        );

        $exportLog = $orderExportService->storeExport($exportLog);

        return $orderExportService->downloadResponse($exportLog);
    }

    public function readingHistory(
        ReadingHistoryExportRequest $request,
        CustomerDataPortabilityService $customerDataPortabilityService
    ): BinaryFileResponse {
        $validated = $request->validated();
        $filters = $customerDataPortabilityService->normalizeReadingHistoryFilters($validated);
        $columns = array_keys(CustomerDataPortabilityService::READING_HISTORY_COLUMNS);
        $recordCount = $customerDataPortabilityService->countReadingHistoryRecords($request->user(), $filters);

        $exportLog = $customerDataPortabilityService->createLog(
            $request->user()->id,
            CustomerDataPortabilityService::READING_HISTORY_EXPORT,
            $validated['format'],
            $filters,
            $columns,
            $recordCount
        );

        $exportLog = $customerDataPortabilityService->storeReadingHistoryExport($exportLog);

        return $customerDataPortabilityService->downloadResponse($exportLog);
    }

    public function download(
        ExportLog $exportLog,
        CustomerDataPortabilityService $customerDataPortabilityService,
        OrderExportService $orderExportService
    ): BinaryFileResponse {
        abort_unless($exportLog->user_id === request()->user()->id, 404);

        if ($exportLog->export_type === OrderExportService::CUSTOMER_ORDER_HISTORY_EXPORT) {
            return $orderExportService->downloadResponse($exportLog);
        }

        abort_unless(
            in_array($exportLog->export_type, [
                CustomerDataPortabilityService::PERSONAL_DATA_EXPORT,
                CustomerDataPortabilityService::READING_HISTORY_EXPORT,
            ], true),
            404
        );

        return $customerDataPortabilityService->downloadResponse($exportLog);
    }
}
