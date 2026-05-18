<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BookImportRequest;
use App\Jobs\ImportBooksJob;
use App\Models\ImportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\AuditTrailService;
use App\Services\BookExportService;
use App\Services\BookImportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookImportController extends Controller
{
    public function store(
        BookImportRequest $request,
        BookImportService $bookImportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse
    {
        $importLog = $bookImportService->createLog(
            $request->user()->id,
            $request->file('import_file'),
            $request->validated('duplicate_strategy')
        );

        ImportBooksJob::dispatch($importLog->id);
        $notificationService->notifyImportQueued($importLog);
        app(AuditTrailService::class)->recordSystemEvent('book_import_queued', $importLog, [
            'filename' => $importLog->filename,
            'status' => $importLog->status?->value,
        ], ['system', 'imports'], $importLog->id);

        return redirect()
            ->route('admin.books.index')
            ->with('success', "Import queued for '{$importLog->filename}'. Check the recent operations section for progress.");
    }

    public function template(string $format, BookExportService $bookExportService): BinaryFileResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        return $bookExportService->templateExport($format);
    }

    public function failureReport(ImportLog $importLog, BookExportService $bookExportService): BinaryFileResponse
    {
        abort_unless($importLog->failure_report_path, 404);

        return $bookExportService->failureReportResponse($importLog->failure_report_path);
    }
}
