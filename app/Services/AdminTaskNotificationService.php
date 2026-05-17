<?php

namespace App\Services;

use App\Models\BackupMonitoring;
use App\Models\ExportLog;
use App\Models\ImportLog;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Notifications\AdminOperationalTaskNotification;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Throwable;

class AdminTaskNotificationService
{
    public function notifyImportQueued(ImportLog $importLog): void
    {
        $type = $this->importTypeLabel($importLog);

        $this->sendToAdmins([
            'task_category' => 'import',
            'event' => 'queued',
            'title' => "{$type} import queued",
            'message' => "Queued {$importLog->filename} for import.",
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'import_log',
            'resource_id' => $importLog->id,
            'filename' => $importLog->filename,
            'format' => strtoupper((string) $importLog->file_format),
        ]);
    }

    public function notifyImportCompleted(ImportLog $importLog): void
    {
        $type = $this->importTypeLabel($importLog);
        $message = "Imported {$importLog->success_count} row(s) from {$importLog->filename}.";

        if (($importLog->failure_count ?? 0) > 0) {
            $message .= " {$importLog->failure_count} row(s) need review.";
        }

        $payload = [
            'task_category' => 'import',
            'event' => 'completed',
            'title' => "{$type} import completed",
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'import_log',
            'resource_id' => $importLog->id,
            'filename' => $importLog->filename,
            'format' => strtoupper((string) $importLog->file_format),
        ];

        if ($importLog->failure_report_path) {
            $payload['failure_report_url'] = $this->importFailureReportUrl($importLog);
        }

        $this->sendToAdmins($payload);
    }

    public function notifyImportFailed(ImportLog $importLog, string $message): void
    {
        $type = $this->importTypeLabel($importLog);

        $payload = [
            'task_category' => 'import',
            'event' => 'failed',
            'title' => "{$type} import failed",
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'import_log',
            'resource_id' => $importLog->id,
            'filename' => $importLog->filename,
            'format' => strtoupper((string) $importLog->file_format),
        ];

        if ($importLog->failure_report_path) {
            $payload['failure_report_url'] = $this->importFailureReportUrl($importLog);
        }

        $this->sendToAdmins($payload);
    }

    public function notifyExportQueued(ExportLog $exportLog): void
    {
        $this->sendToAdmins([
            'task_category' => $this->taskCategoryForExport($exportLog),
            'event' => 'queued',
            'title' => $this->exportTitle($exportLog, 'queued'),
            'message' => "Queued {$this->exportSubject($exportLog)} for {$exportLog->record_count} record(s).",
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'export_log',
            'resource_id' => $exportLog->id,
            'record_count' => $exportLog->record_count,
            'format' => strtoupper((string) $exportLog->file_format),
        ]);
    }

    public function notifyExportCompleted(ExportLog $exportLog): void
    {
        $payload = [
            'task_category' => $this->taskCategoryForExport($exportLog),
            'event' => 'completed',
            'title' => $this->exportTitle($exportLog, 'completed'),
            'message' => "Created {$this->exportSubject($exportLog)} for {$exportLog->record_count} record(s).",
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'export_log',
            'resource_id' => $exportLog->id,
            'record_count' => $exportLog->record_count,
            'format' => strtoupper((string) $exportLog->file_format),
        ];

        $downloadUrl = $this->exportDownloadUrl($exportLog);

        if ($downloadUrl) {
            $payload['download_url'] = $downloadUrl;
        }

        $this->sendToAdmins($payload);
    }

    public function notifyExportFailed(ExportLog $exportLog, string $message): void
    {
        $this->sendToAdmins([
            'task_category' => $this->taskCategoryForExport($exportLog),
            'event' => 'failed',
            'title' => $this->exportTitle($exportLog, 'failed'),
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'export_log',
            'resource_id' => $exportLog->id,
            'record_count' => $exportLog->record_count,
            'format' => strtoupper((string) $exportLog->file_format),
        ]);
    }

    public function notifyBackupQueued(BackupMonitoring $backupRun): void
    {
        $type = $this->backupTypeLabel($backupRun->backup_type);

        $this->sendToAdmins([
            'task_category' => 'backup',
            'event' => 'queued',
            'title' => "{$type} backup queued",
            'message' => "Started a {$type} database backup.",
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'backup_monitoring',
            'resource_id' => $backupRun->id,
        ]);
    }

    public function notifyBackupCompleted(BackupMonitoring $backupRun): void
    {
        $type = $this->backupTypeLabel($backupRun->backup_type);
        $message = "Completed a {$type} database backup.";

        if ($backupRun->archive_path) {
            $message .= " Archive: {$backupRun->archive_path}.";
        }

        $this->sendToAdmins([
            'task_category' => 'backup',
            'event' => 'completed',
            'title' => "{$type} backup completed",
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'backup_monitoring',
            'resource_id' => $backupRun->id,
        ]);
    }

    public function notifyBackupFailed(BackupMonitoring $backupRun, string $message): void
    {
        $type = $this->backupTypeLabel($backupRun->backup_type);

        $this->sendToAdmins([
            'task_category' => 'backup',
            'event' => 'failed',
            'title' => "{$type} backup failed",
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'backup_monitoring',
            'resource_id' => $backupRun->id,
        ]);
    }

    public function notifyScheduledReportQueued(ExportLog $exportLog): void
    {
        $this->sendToAdmins([
            'task_category' => 'report',
            'event' => 'queued',
            'title' => 'Daily sales report queued',
            'message' => 'Queued the scheduled daily sales report for generation.',
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'export_log',
            'resource_id' => $exportLog->id,
            'record_count' => $exportLog->record_count,
            'format' => strtoupper((string) $exportLog->file_format),
        ]);
    }

    public function notifyScheduledReportCompleted(ExportLog $exportLog, int $recipientCount): void
    {
        $payload = [
            'task_category' => 'report',
            'event' => 'completed',
            'title' => 'Daily sales report completed',
            'message' => "Generated and sent the daily sales report to {$recipientCount} administrator(s).",
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => 'export_log',
            'resource_id' => $exportLog->id,
            'record_count' => $exportLog->record_count,
            'format' => strtoupper((string) $exportLog->file_format),
        ];

        $downloadUrl = $this->exportDownloadUrl($exportLog);

        if ($downloadUrl) {
            $payload['download_url'] = $downloadUrl;
        }

        $this->sendToAdmins($payload);
    }

    public function notifyScheduledReportFailed(?ExportLog $exportLog, ScheduledTask $task, Throwable|string $failure): void
    {
        $message = $failure instanceof Throwable ? $failure->getMessage() : $failure;

        $this->sendToAdmins([
            'task_category' => 'report',
            'event' => 'failed',
            'title' => 'Daily sales report failed',
            'message' => $message,
            'occurred_at' => now()->toIso8601String(),
            'resource_type' => $exportLog ? 'export_log' : 'scheduled_task',
            'resource_id' => $exportLog?->id ?? $task->id,
        ]);
    }

    public function feedForUser(User $user, int $limit = 10): array
    {
        $notifications = $user->notifications()
            ->latest()
            ->limit($limit)
            ->get()
            ->map(fn (DatabaseNotification $notification) => $this->transformNotification($notification))
            ->values()
            ->all();

        return [
            'unread_count' => $user->unreadNotifications()->count(),
            'notifications' => $notifications,
        ];
    }

    private function sendToAdmins(array $payload): void
    {
        $admins = User::query()
            ->where('role', 'admin')
            ->get();

        if ($admins->isEmpty()) {
            return;
        }

        Notification::send($admins, new AdminOperationalTaskNotification($payload));
    }

    private function transformNotification(DatabaseNotification $notification): array
    {
        $data = $notification->data;
        $occurredAt = data_get($data, 'occurred_at', $notification->created_at?->toIso8601String());

        return [
            'id' => $notification->id,
            'title' => (string) data_get($data, 'title', 'Notification'),
            'message' => (string) data_get($data, 'message', ''),
            'task_category' => data_get($data, 'task_category'),
            'event' => data_get($data, 'event'),
            'occurred_at' => $occurredAt,
            'occurred_at_human' => $notification->created_at?->diffForHumans(),
            'read_at' => $notification->read_at?->toIso8601String(),
            'download_url' => data_get($data, 'download_url'),
            'failure_report_url' => data_get($data, 'failure_report_url'),
            'details_url' => data_get($data, 'details_url'),
            'record_count' => data_get($data, 'record_count'),
            'filename' => data_get($data, 'filename'),
            'format' => data_get($data, 'format'),
            'resource_type' => data_get($data, 'resource_type'),
            'resource_id' => data_get($data, 'resource_id'),
            'read_url' => route('admin.notifications.read', $notification->id),
        ];
    }

    private function importTypeLabel(ImportLog $importLog): string
    {
        return ($importLog->metadata['import_type'] ?? null) === 'users' ? 'User' : 'Book';
    }

    private function taskCategoryForExport(ExportLog $exportLog): string
    {
        return in_array($exportLog->export_type, [
            OrderExportService::FINANCIAL_REVENUE_SUMMARY,
            OrderExportService::SCHEDULED_DAILY_SALES_REPORT,
        ], true) ? 'report' : 'export';
    }

    private function exportTitle(ExportLog $exportLog, string $event): string
    {
        return sprintf('%s %s', $this->exportSubjectLabel($exportLog), $event);
    }

    private function exportSubject(ExportLog $exportLog): string
    {
        return match ($exportLog->export_type) {
            'users' => 'a user export',
            'books' => 'a book export',
            OrderExportService::ADMIN_ORDER_EXPORT => 'an order export',
            OrderExportService::FINANCIAL_REVENUE_SUMMARY => 'a revenue summary report',
            OrderExportService::SCHEDULED_DAILY_SALES_REPORT => 'the daily sales report',
            default => 'an export',
        };
    }

    private function exportSubjectLabel(ExportLog $exportLog): string
    {
        return match ($exportLog->export_type) {
            'users' => 'User export',
            'books' => 'Book export',
            OrderExportService::ADMIN_ORDER_EXPORT => 'Order export',
            OrderExportService::FINANCIAL_REVENUE_SUMMARY => 'Revenue summary report',
            OrderExportService::SCHEDULED_DAILY_SALES_REPORT => 'Daily sales report',
            default => 'Export',
        };
    }

    private function exportDownloadUrl(ExportLog $exportLog): ?string
    {
        return match ($exportLog->export_type) {
            'users' => route('admin.users.export.download', $exportLog),
            'books' => route('admin.books.export.download', $exportLog),
            OrderExportService::ADMIN_ORDER_EXPORT => route('admin.orders.export.download', $exportLog),
            OrderExportService::FINANCIAL_REVENUE_SUMMARY,
            OrderExportService::SCHEDULED_DAILY_SALES_REPORT => route('admin.reports.download', $exportLog),
            default => null,
        };
    }

    private function importFailureReportUrl(ImportLog $importLog): ?string
    {
        return match ($this->importTypeLabel($importLog)) {
            'User' => route('admin.users.import.failure-report', $importLog),
            'Book' => route('admin.books.import.failure-report', $importLog),
            default => null,
        };
    }

    private function backupTypeLabel(string $backupType): string
    {
        return ucfirst(str_replace('_', ' ', $backupType));
    }
}
