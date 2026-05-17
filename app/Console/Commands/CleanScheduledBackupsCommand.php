<?php

namespace App\Console\Commands;

use App\Services\BackupCommandRunner;
use App\Services\BackupOrchestrator;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class CleanScheduledBackupsCommand extends Command
{
    protected $signature = 'ops:backup-clean';

    protected $description = 'Clean old backups with lifecycle logging.';

    public function handle(
        BackupCommandRunner $backupCommandRunner,
        BackupOrchestrator $backupOrchestrator,
        ScheduledTaskLogger $scheduledTaskLogger
    ): int {
        $task = $scheduledTaskLogger->startTask(
            taskKey: 'backup_clean',
            commandName: $this->signature,
            runContext: [
                'wrapped_command' => 'backup:clean',
            ],
        );

        $backupRun = $backupOrchestrator->beginBackupRun(
            backupType: 'cleanup',
            metadata: [
                'wrapped_command' => 'backup:clean',
            ],
        );

        try {
            $result = $backupCommandRunner->cleanBackups();

            if (($result['exit_code'] ?? self::FAILURE) !== self::SUCCESS) {
                throw new RuntimeException($result['output'] ?: 'The backup:clean command failed.');
            }

            $backupOrchestrator->completeBackupRun(
                $backupRun,
                statusPayload: [
                    'wrapped_command' => 'backup:clean',
                    'exit_code' => $result['exit_code'],
                    'output' => $result['output'],
                ],
                metadata: [
                    'cleanup_completed' => true,
                ],
            );

            $scheduledTaskLogger->markSuccess(
                $task,
                'Backup cleanup completed successfully.',
                [
                    'backup_type' => 'cleanup',
                ],
                self::SUCCESS
            );

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $backupOrchestrator->failBackupRun(
                $backupRun,
                $throwable,
                statusPayload: [
                    'wrapped_command' => 'backup:clean',
                ],
            );

            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Backup cleanup failed.',
                [
                    'backup_type' => 'cleanup',
                ],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}
