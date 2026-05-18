<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UserImportRequest;
use App\Jobs\ImportUsersJob;
use App\Models\ImportLog;
use App\Services\AdminTaskNotificationService;
use App\Services\AuditTrailService;
use App\Services\BookExportService;
use App\Services\UserExportService;
use App\Services\UserImportService;
use Illuminate\Http\RedirectResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserImportController extends Controller
{
    public function store(
        UserImportRequest $request,
        UserImportService $userImportService,
        AdminTaskNotificationService $notificationService
    ): RedirectResponse
    {
        $validated = $request->validated();

        $importLog = $userImportService->createLog(
            $request->user()->id,
            $request->file('import_file'),
            $validated['duplicate_strategy'],
            $validated['role'],
            $validated['default_password']
        );

        ImportUsersJob::dispatch($importLog->id);
        $notificationService->notifyImportQueued($importLog);
        app(AuditTrailService::class)->recordSystemEvent('user_import_queued', $importLog, [
            'filename' => $importLog->filename,
            'status' => $importLog->status?->value,
            'role' => $validated['role'],
        ], ['system', 'imports'], $importLog->id);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "User import queued for '{$importLog->filename}'. Check recent operations for progress.");
    }

    public function template(string $format, UserExportService $userExportService): BinaryFileResponse
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        return $userExportService->templateExport($format);
    }

    public function failureReport(ImportLog $importLog, BookExportService $bookExportService): BinaryFileResponse
    {
        abort_unless(
            ($importLog->metadata['import_type'] ?? null) === 'users' && $importLog->failure_report_path,
            404
        );

        return $bookExportService->failureReportResponse($importLog->failure_report_path);
    }
}
