<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class BackupExecutionService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly BackupCommandRunner $backupCommandRunner,
        private readonly BackupOrchestrator $backupOrchestrator,
        private readonly ScheduledTaskLogger $scheduledTaskLogger,
        private readonly AdminTaskNotificationService $notificationService,
    ) {
    }

    public function runBackup(
        string $taskKey,
        string $commandName,
        string $backupType,
        array $runContext = [],
        ?int $initiatedBy = null,
        bool $disableBackupNotifications = false,
    ): array {
        $task = $this->scheduledTaskLogger->startTask(
            taskKey: $taskKey,
            commandName: $commandName,
            runContext: $runContext,
            initiatedBy: $initiatedBy,
        );

        $backupRun = $this->backupOrchestrator->beginBackupRun(
            backupType: $backupType,
            initiatedBy: $initiatedBy,
            metadata: $runContext,
        );

        $this->notificationService->notifyBackupQueued($backupRun);
        $this->auditTrailService->recordSystemEvent('admin_backup_run', $backupRun, [
            'backup_type' => $backupType,
            'status' => 'queued',
        ], ['system', 'critical'], $backupRun->id);

        try {
            $result = $this->backupCommandRunner->runBackup($disableBackupNotifications);

            if (($result['exit_code'] ?? 1) !== 0) {
                throw new RuntimeException($result['output'] ?: 'The backup:run command failed.');
            }

            $artifact = $this->backupCommandRunner->findLatestBackupArtifact($backupRun->storage_disk);

            $backupRun = $this->backupOrchestrator->completeBackupRun(
                $backupRun,
                archivePath: $artifact['archive_path'] ?? null,
                archiveSizeBytes: $artifact['archive_size_bytes'] ?? null,
                statusPayload: [
                    'wrapped_command' => 'backup:run',
                    'exit_code' => $result['exit_code'],
                    'output' => $result['output'],
                ],
                metadata: [
                    'artifact_discovered' => (bool) ($artifact['archive_path'] ?? null),
                ],
            );

            $task = $this->scheduledTaskLogger->markSuccess(
                $task,
                $backupType === 'manual'
                    ? 'Manual backup completed successfully.'
                    : 'Scheduled backup completed successfully.',
                [
                    'backup_type' => $backupType,
                    'archive_path' => $artifact['archive_path'] ?? null,
                    'archive_size_bytes' => $artifact['archive_size_bytes'] ?? null,
                ],
                0
            );

            $this->notificationService->notifyBackupCompleted($backupRun);
            $this->auditTrailService->recordSystemEvent('backup_completed', $backupRun, [
                'backup_type' => $backupType,
                'archive_path' => $artifact['archive_path'] ?? null,
            ], ['system'], $backupRun->id);

            return [
                'exit_code' => 0,
                'task' => $task,
                'backup_run' => $backupRun,
                'artifact' => $artifact,
                'output' => $result['output'],
            ];
        } catch (Throwable $throwable) {
            $backupRun = $this->backupOrchestrator->failBackupRun(
                $backupRun,
                $throwable,
                statusPayload: [
                    'wrapped_command' => 'backup:run',
                ],
            );

            $task = $this->scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                $backupType === 'manual'
                    ? 'Manual backup failed.'
                    : 'Scheduled backup failed.',
                [
                    'backup_type' => $backupType,
                ],
                1
            );

            $this->notificationService->notifyBackupFailed($backupRun, $throwable->getMessage());
            $this->auditTrailService->recordSystemEvent('backup_failed', $backupRun, [
                'backup_type' => $backupType,
                'error' => $throwable->getMessage(),
            ], ['system'], $backupRun->id);

            report($throwable);

            return [
                'exit_code' => 1,
                'task' => $task,
                'backup_run' => $backupRun,
                'error' => $throwable->getMessage(),
            ];
        }
    }
}
