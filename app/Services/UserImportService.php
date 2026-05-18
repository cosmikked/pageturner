<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Imports\UsersImport;
use App\Models\ImportLog;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class UserImportService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly AdminTaskNotificationService $notificationService
    ) {
    }

    public function createLog(
        int $userId,
        UploadedFile $file,
        string $duplicateStrategy,
        string $role,
        string $defaultPassword
    ): ImportLog
    {
        $storedPath = 'imports/users/'.Str::uuid().'.'.$file->getClientOriginalExtension();
        $disk = 'public';
        $fullPath = Storage::disk($disk)->path($storedPath);
        $directory = dirname($fullPath);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        file_put_contents($fullPath, $file->get());

        return ImportLog::create([
            'user_id' => $userId,
            'filename' => $file->getClientOriginalName(),
            'storage_disk' => $disk,
            'file_path' => $storedPath,
            'file_format' => strtolower($file->getClientOriginalExtension()),
            'duplicate_strategy' => $duplicateStrategy,
            'status' => OperationalLogStatus::Pending,
            'metadata' => [
                'import_type' => 'users',
                'role' => $role,
                'default_password_hash' => Hash::make($defaultPassword),
                'original_size' => $file->getSize(),
            ],
        ]);
    }

    public function process(ImportLog $importLog): ImportLog
    {
        $metadata = $importLog->metadata ?? [];

        $importLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
            'total_rows' => $this->detectTotalRows($importLog),
        ]);

        $import = new UsersImport(
            $importLog->id,
            $importLog->duplicate_strategy ?? 'skip',
            $metadata['role'] ?? 'customer',
            $metadata['default_password_hash'] ?? throw new Exception('Default password metadata is missing.')
        );

        Excel::import($import, $importLog->file_path, $importLog->storage_disk);

        $importLog->refresh();

        if ($importLog->failure_count > 0) {
            $importLog->update([
                'failure_report_path' => $this->writeFailureReport($importLog),
            ]);
        }

        $importLog->update([
            'status' => OperationalLogStatus::Completed,
            'finished_at' => now(),
        ]);

        $importLog = $importLog->fresh();
        $this->notificationService->notifyImportCompleted($importLog);
        $this->auditTrailService->recordSystemEvent('user_import_completed', $importLog, [
            'filename' => $importLog->filename,
            'success_count' => $importLog->success_count,
            'failure_count' => $importLog->failure_count,
            'role' => $metadata['role'] ?? null,
        ], ['system', 'imports'], $importLog->id);

        return $importLog;
    }

    public function appendFailures(ImportLog $importLog, array $failures): void
    {
        $currentFailures = $importLog->failure_details ?? [];

        $importLog->update([
            'failure_details' => array_values(array_merge($currentFailures, $failures)),
            'failure_count' => count($currentFailures) + count($failures),
        ]);
    }

    public function incrementProgress(ImportLog $importLog, int $processedCount, int $successfulCount): void
    {
        $importLog->incrementEach([
            'processed_rows' => $processedCount,
            'success_count' => $successfulCount,
        ]);
    }

    public function markAsFailed(ImportLog $importLog, string $message): void
    {
        $metadata = $importLog->metadata ?? [];
        $metadata['error'] = $message;

        $importLog->update([
            'status' => OperationalLogStatus::Failed,
            'finished_at' => now(),
            'metadata' => $metadata,
        ]);

        $this->notificationService->notifyImportFailed($importLog->fresh(), $message);
        $this->auditTrailService->recordSystemEvent('user_import_failed', $importLog, [
            'filename' => $importLog->filename,
            'error' => $message,
        ], ['system', 'imports'], $importLog->id);
    }

    private function detectTotalRows(ImportLog $importLog): int
    {
        $fullPath = Storage::disk($importLog->storage_disk)->path((string) $importLog->file_path);
        $reader = IOFactory::createReaderForFile($fullPath);
        $worksheetInfo = $reader->listWorksheetInfo($fullPath);
        $rowCount = (int) ($worksheetInfo[0]['totalRows'] ?? 1);

        return max($rowCount - 1, 0);
    }

    private function writeFailureReport(ImportLog $importLog): string
    {
        $path = sprintf('imports/users/failures/import-failures-%d.csv', $importLog->id);
        $fullPath = Storage::disk('public')->path($path);
        $directory = dirname($fullPath);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $handle = fopen($fullPath, 'wb');

        if ($handle === false) {
            throw new Exception('Unable to create failure report.');
        }

        fputcsv($handle, ['row', 'attribute', 'errors', 'values']);

        foreach ($importLog->failure_details ?? [] as $failure) {
            fputcsv($handle, [
                $failure['row'] ?? '',
                $failure['attribute'] ?? '',
                implode(' | ', $failure['errors'] ?? []),
                json_encode($failure['values'] ?? [], JSON_UNESCAPED_SLASHES),
            ]);
        }

        fclose($handle);

        return $path;
    }
}
