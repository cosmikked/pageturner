<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Models\BackupMonitoring;
use Throwable;

class BackupMonitoringLogger
{
    public function startRun(
        string $backupType,
        ?string $storageDisk = null,
        array $metadata = [],
        ?int $initiatedBy = null
    ): BackupMonitoring {
        return BackupMonitoring::create([
            'initiated_by' => $initiatedBy,
            'backup_type' => $backupType,
            'storage_disk' => $storageDisk ?? $this->primaryConfiguredDisk(),
            'status' => OperationalLogStatus::Processing,
            'verification_status' => OperationalLogStatus::Pending->value,
            'health_status' => OperationalLogStatus::Pending->value,
            'started_at' => now(),
            'metadata' => array_merge([
                'target_disks' => $this->configuredBackupDisks(),
                'cloud_disk_configured' => $this->isCloudBackupConfigured(),
            ], $metadata),
        ]);
    }

    public function markSuccess(
        BackupMonitoring $backupRun,
        ?string $archivePath = null,
        ?int $archiveSizeBytes = null,
        array $statusPayload = [],
        array $metadata = [],
        string $verificationStatus = OperationalLogStatus::Completed->value,
        string $healthStatus = OperationalLogStatus::Completed->value
    ): BackupMonitoring {
        $finishedAt = now();

        $backupRun->update([
            'archive_path' => $archivePath ?? $backupRun->archive_path,
            'archive_size_bytes' => $archiveSizeBytes ?? $backupRun->archive_size_bytes,
            'status' => OperationalLogStatus::Completed,
            'verification_status' => $verificationStatus,
            'health_status' => $healthStatus,
            'status_payload' => $statusPayload,
            'metadata' => array_merge($backupRun->metadata ?? [], $metadata),
            'finished_at' => $finishedAt,
        ]);

        return $backupRun->fresh();
    }

    public function markFailure(
        BackupMonitoring $backupRun,
        Throwable|string $failure,
        array $statusPayload = [],
        array $metadata = [],
        string $verificationStatus = OperationalLogStatus::Failed->value,
        string $healthStatus = OperationalLogStatus::Failed->value
    ): BackupMonitoring {
        $finishedAt = now();

        $backupRun->update([
            'status' => OperationalLogStatus::Failed,
            'verification_status' => $verificationStatus,
            'health_status' => $healthStatus,
            'failure_message' => $failure instanceof Throwable ? $failure->getMessage() : $failure,
            'status_payload' => $statusPayload,
            'metadata' => array_merge($backupRun->metadata ?? [], $metadata),
            'finished_at' => $finishedAt,
        ]);

        return $backupRun->fresh();
    }

    public function configuredBackupDisks(): array
    {
        $disks = config('backup.backup.destination.disks', ['local']);

        return array_values(array_unique(array_filter($disks, fn ($disk) => is_string($disk) && $disk !== '')));
    }

    public function primaryConfiguredDisk(): string
    {
        return $this->configuredBackupDisks()[0] ?? 'local';
    }

    public function isCloudBackupConfigured(): bool
    {
        return in_array('s3', $this->configuredBackupDisks(), true);
    }
}
