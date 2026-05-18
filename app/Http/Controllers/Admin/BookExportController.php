<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookExportRequest;
use App\Jobs\ExportBooksJob;
use App\Models\ExportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\AuditTrailService;
use App\Services\BookExportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookExportController extends Controller
{
    public function store(
        BookExportRequest $request,
        BookExportService $bookExportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse|BinaryFileResponse
    {
        $validated = $request->validated();
        $filters = $bookExportService->normalizeFilters($validated);
        $columns = $bookExportService->normalizeColumns($validated['columns']);
        $recordCount = $bookExportService->countRecords($filters);

        $exportLog = $bookExportService->createLog(
            $request->user()->id,
            $validated['format'],
            $filters,
            $columns,
            $recordCount
        );

        if ($recordCount > BookExportService::LARGE_EXPORT_THRESHOLD) {
            ExportBooksJob::dispatch($exportLog->id);
            $notificationService->notifyExportQueued($exportLog);
            app(AuditTrailService::class)->recordSystemEvent('book_export_queued', $exportLog, [
                'record_count' => $recordCount,
                'format' => $validated['format'],
            ], ['system', 'exports'], $exportLog->id);

            return redirect()
                ->route('admin.books.index')
                ->with('success', "Export queued for {$recordCount} books. Download it from recent export operations once it completes.");
        }

        $exportLog = $bookExportService->storeExport($exportLog);

        return $bookExportService->downloadResponse($exportLog);
    }

    public function download(ExportLog $exportLog, BookExportService $bookExportService): BinaryFileResponse
    {
        abort_unless($exportLog->output_path, 404);

        return $bookExportService->downloadResponse($exportLog);
    }
}
