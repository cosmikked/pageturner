<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Exports\RowsExport;
use App\Models\ExportLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class UserExportService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly AdminTaskNotificationService $notificationService
    ) {
    }

    public const LARGE_EXPORT_THRESHOLD = 1000;

    public const AVAILABLE_COLUMNS = [
        'id' => 'ID',
        'name' => 'Name',
        'email' => 'Email',
        'role' => 'Role',
        'email_verified_at' => 'Email Verified At',
        'created_at' => 'Created At',
    ];

    public const REDACTION_MODES = [
        'none' => 'No Redaction',
        'redact_names' => 'Redact Names',
        'redact_emails' => 'Redact Emails',
        'redact_names_and_emails' => 'Redact Names and Emails',
    ];

    public function normalizeFilters(array $validated): array
    {
        return array_filter([
            'role' => $validated['role'] ?? null,
            'verification_status' => $validated['verification_status'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ], static fn ($value) => ! ($value === null || $value === ''));
    }

    public function normalizeColumns(array $columns): array
    {
        $availableColumns = array_keys(self::AVAILABLE_COLUMNS);
        $normalized = array_values(array_unique(array_values(array_intersect($columns, $availableColumns))));

        return $normalized !== [] ? $normalized : $availableColumns;
    }

    public function buildFilteredQuery(array $filters): Builder
    {
        return User::query()
            ->when($filters['role'] ?? null, fn (Builder $query, string $role) => $query->where('role', $role))
            ->when(
                $filters['verification_status'] ?? null,
                fn (Builder $query, string $status) => $status === 'verified'
                    ? $query->whereNotNull('email_verified_at')
                    : $query->whereNull('email_verified_at')
            )
            ->when($filters['date_from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('created_at', '<=', $date))
            ->orderBy('id');
    }

    public function countRecords(array $filters): int
    {
        return $this->buildFilteredQuery($filters)->count();
    }

    public function createLog(int $userId, string $format, array $filters, array $columns, int $recordCount, string $redactionMode): ExportLog
    {
        return ExportLog::create([
            'user_id' => $userId,
            'export_type' => 'users',
            'file_format' => $format,
            'filters' => $filters,
            'selected_columns' => $columns,
            'status' => OperationalLogStatus::Pending,
            'record_count' => $recordCount,
            'storage_disk' => 'local',
            'metadata' => [
                'threshold' => self::LARGE_EXPORT_THRESHOLD,
                'redaction_mode' => $redactionMode,
            ],
            'queued_at' => $recordCount > self::LARGE_EXPORT_THRESHOLD ? now() : null,
        ]);
    }

    public function storeExport(ExportLog $exportLog): ExportLog
    {
        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $path = $this->buildStoragePath($exportLog);
        $columns = $this->columnLabels($exportLog->selected_columns ?? []);
        $redactionMode = $exportLog->metadata['redaction_mode'] ?? 'none';
        $rows = $this->buildFilteredQuery($exportLog->filters ?? [])
            ->get()
            ->map(fn (User $user) => $this->mapUser($user, array_keys($columns), $redactionMode));

        if ($exportLog->file_format === 'pdf') {
            $pdf = Pdf::loadView('exports.users.pdf', [
                'rows' => $rows,
                'columns' => $columns,
                'generatedAt' => now(),
                'redactionMode' => self::REDACTION_MODES[$redactionMode] ?? self::REDACTION_MODES['none'],
            ]);

            Storage::disk('local')->put($path, $pdf->output());
        } else {
            $writerType = $exportLog->file_format === 'csv'
                ? \Maatwebsite\Excel\Excel::CSV
                : \Maatwebsite\Excel\Excel::XLSX;

            Excel::store(
                new RowsExport([
                    array_values($columns),
                    ...$rows->map(fn (array $row) => array_values($row))->all(),
                ]),
                $path,
                'local',
                $writerType
            );
        }

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $exportLog = $exportLog->fresh();
        $this->notificationService->notifyExportCompleted($exportLog);
        $this->auditTrailService->recordSystemEvent('user_export_completed', $exportLog, [
            'record_count' => $exportLog->record_count,
            'format' => $exportLog->file_format,
            'redaction_mode' => $redactionMode,
        ], ['system', 'exports'], $exportLog->id);

        return $exportLog;
    }

    public function templateExport(string $format): BinaryFileResponse
    {
        $fileName = 'user-import-template.'.$format;
        $rowsExport = new RowsExport([
            ['name', 'email'],
        ]);

        if ($format === 'csv') {
            return Excel::download($rowsExport, $fileName, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download($rowsExport, $fileName, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function downloadResponse(ExportLog $exportLog): BinaryFileResponse
    {
        $path = $exportLog->output_path;
        abort_unless($path && Storage::disk($exportLog->storage_disk)->exists($path), 404);

        $exportLog->update([
            'downloaded_at' => now(),
        ]);

        return response()->download(
            Storage::disk($exportLog->storage_disk)->path($path),
            basename($path)
        );
    }

    public function markAsFailed(ExportLog $exportLog, string $message): void
    {
        $metadata = $exportLog->metadata ?? [];
        $metadata['error'] = $message;

        $exportLog->update([
            'status' => OperationalLogStatus::Failed,
            'finished_at' => now(),
            'metadata' => $metadata,
        ]);

        $this->notificationService->notifyExportFailed($exportLog->fresh(), $message);
        $this->auditTrailService->recordSystemEvent('user_export_failed', $exportLog, [
            'record_count' => $exportLog->record_count,
            'error' => $message,
        ], ['system', 'exports'], $exportLog->id);
    }

    public function columnLabels(array $columns): array
    {
        $columns = $this->normalizeColumns($columns);

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => self::AVAILABLE_COLUMNS[$column]])
            ->all();
    }

    private function mapUser(User $user, array $columns, string $redactionMode): array
    {
        $columnMap = [
            'id' => $user->id,
            'name' => $this->redactName($user->name, $redactionMode),
            'email' => $this->redactEmail($user->email, $redactionMode),
            'role' => ucfirst($user->role),
            'email_verified_at' => $user->email_verified_at?->format('Y-m-d H:i:s'),
            'created_at' => $user->created_at?->format('Y-m-d H:i:s'),
        ];

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => $columnMap[$column] ?? null])
            ->all();
    }

    private function redactName(string $name, string $mode): string
    {
        if (! in_array($mode, ['redact_names', 'redact_names_and_emails'], true)) {
            return $name;
        }

        return '[REDACTED NAME]';
    }

    private function redactEmail(string $email, string $mode): string
    {
        if (! in_array($mode, ['redact_emails', 'redact_names_and_emails'], true)) {
            return $email;
        }

        return '[REDACTED EMAIL]';
    }

    private function buildStoragePath(ExportLog $exportLog): string
    {
        return sprintf(
            'exports/users/%d/users-export-%d.%s',
            $exportLog->user_id,
            $exportLog->id,
            $exportLog->file_format
        );
    }
}
