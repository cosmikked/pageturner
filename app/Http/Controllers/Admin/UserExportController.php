<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserExportRequest;
use App\Jobs\ExportUsersJob;
use App\Models\ExportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\AuditTrailService;
use App\Services\UserExportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserExportController extends Controller
{
    public function store(
        UserExportRequest $request,
        UserExportService $userExportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse|BinaryFileResponse
    {
        $validated = $request->validated();
        $filters = $userExportService->normalizeFilters($validated);
        $columns = $userExportService->normalizeColumns($validated['columns']);
        $recordCount = $userExportService->countRecords($filters);

        $exportLog = $userExportService->createLog(
            $request->user()->id,
            $validated['format'],
            $filters,
            $columns,
            $recordCount,
            $validated['redaction_mode']
        );

        if ($recordCount > UserExportService::LARGE_EXPORT_THRESHOLD) {
            ExportUsersJob::dispatch($exportLog->id);
            $notificationService->notifyExportQueued($exportLog);
            app(AuditTrailService::class)->recordSystemEvent('user_export_queued', $exportLog, [
                'record_count' => $recordCount,
                'format' => $validated['format'],
                'redaction_mode' => $validated['redaction_mode'],
            ], ['system', 'exports'], $exportLog->id);

            return redirect()
                ->route('admin.users.index')
                ->with('success', "User export queued for {$recordCount} users. Download it from recent export operations once it completes.");
        }

        $exportLog = $userExportService->storeExport($exportLog);

        return $userExportService->downloadResponse($exportLog);
    }

    public function download(ExportLog $exportLog, UserExportService $userExportService): BinaryFileResponse
    {
        abort_unless($exportLog->export_type === 'users' && $exportLog->output_path, 404);

        return $userExportService->downloadResponse($exportLog);
    }
}
