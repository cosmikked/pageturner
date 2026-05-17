<?php

namespace App\Services;

use App\Models\BackupMonitoring;
use Throwable;

class BackupOrchestrator
{
    public function __construct(
        private readonly BackupMonitoringLogger $backupMonitoringLogger
    ) {
    }

    public function beginBackupRun(
        string $backupType,
        ?int $initiatedBy = null,
        array $metadata = [],
        ?string $storageDisk = null
    ): BackupMonitoring {
        return $this->backupMonitoringLogger->startRun(
            backupType: $backupType,
            storageDisk: $storageDisk,
            metadata: $metadata,
            initiatedBy: $initiatedBy,
        );
    }

    public function completeBackupRun(
        BackupMonitoring $backupRun,
        ?string $archivePath = null,
        ?int $archiveSizeBytes = null,
        array $statusPayload = [],
        array $metadata = [],
        ?string $verificationStatus = null,
        ?string $healthStatus = null
    ): BackupMonitoring {
        return $this->backupMonitoringLogger->markSuccess(
            backupRun: $backupRun,
            archivePath: $archivePath,
            archiveSizeBytes: $archiveSizeBytes,
            statusPayload: $statusPayload,
            metadata: $metadata,
            verificationStatus: $verificationStatus ?? 'completed',
            healthStatus: $healthStatus ?? 'completed',
        );
    }

    public function failBackupRun(
        BackupMonitoring $backupRun,
        Throwable|string $failure,
        array $statusPayload = [],
        array $metadata = [],
        ?string $verificationStatus = null,
        ?string $healthStatus = null
    ): BackupMonitoring {
        return $this->backupMonitoringLogger->markFailure(
            backupRun: $backupRun,
            failure: $failure,
            statusPayload: $statusPayload,
            metadata: $metadata,
            verificationStatus: $verificationStatus ?? 'failed',
            healthStatus: $healthStatus ?? 'failed',
        );
    }
}
