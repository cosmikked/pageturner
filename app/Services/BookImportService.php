<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Imports\BooksImport;
use App\Models\ImportLog;
use Exception;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;

class BookImportService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly AdminTaskNotificationService $notificationService
    ) {
    }

    public function createLog(int $userId, UploadedFile $file, string $duplicateStrategy): ImportLog
    {
        $storedPath = 'imports/books/'.Str::uuid().'.'.$file->getClientOriginalExtension();
        $disk = 'public';
        $fullPath = Storage::disk($disk)->path($storedPath);
        $directory = dirname($fullPath);

        if (! is_dir($directory)) {
            mkdir($directory, 0777, true);
        }

        $stored = copy($file->getRealPath(), $fullPath);

        if (! $stored) {
            throw new Exception('Unable to store import file.');
        }

        return ImportLog::create([
            'user_id' => $userId,
            'filename' => $file->getClientOriginalName(),
            'storage_disk' => $disk,
            'file_path' => $storedPath,
            'file_format' => strtolower($file->getClientOriginalExtension()),
            'duplicate_strategy' => $duplicateStrategy,
            'status' => OperationalLogStatus::Pending,
            'metadata' => [
                'original_size' => $file->getSize(),
            ],
        ]);
    }

    public function process(ImportLog $importLog): ImportLog
    {
        $importLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
            'total_rows' => $this->detectTotalRows($importLog),
        ]);

        $import = new BooksImport($importLog->id, $importLog->duplicate_strategy ?? 'skip');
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
        $this->auditTrailService->recordSystemEvent('book_import_completed', $importLog, [
            'filename' => $importLog->filename,
            'success_count' => $importLog->success_count,
            'failure_count' => $importLog->failure_count,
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
        $this->auditTrailService->recordSystemEvent('book_import_failed', $importLog, [
            'filename' => $importLog->filename,
            'error' => $message,
        ], ['system', 'imports'], $importLog->id);
    }

    private function detectTotalRows(ImportLog $importLog): int
    {
        $fullPath = Storage::disk($importLog->storage_disk)->path((string) $importLog->file_path);

        if (! Storage::disk($importLog->storage_disk)->exists((string) $importLog->file_path)) {
            throw new Exception('Stored import file could not be found.');
        }

        $reader = IOFactory::createReaderForFile($fullPath);
        $worksheetInfo = $reader->listWorksheetInfo($fullPath);
        $rowCount = (int) ($worksheetInfo[0]['totalRows'] ?? 1);

        return max($rowCount - 1, 0);
    }

    private function writeFailureReport(ImportLog $importLog): string
    {
        $path = sprintf('imports/books/failures/import-failures-%d.csv', $importLog->id);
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
