<?php

namespace App\Console\Commands;

use App\Services\BackupCommandRunner;
use App\Services\BackupOrchestrator;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use RuntimeException;
use Throwable;

class MonitorScheduledBackupsCommand extends Command
{
    protected $signature = 'ops:backup-monitor';

    protected $description = 'Run backup health monitoring with lifecycle logging.';

    public function handle(
        BackupCommandRunner $backupCommandRunner,
        BackupOrchestrator $backupOrchestrator,
        ScheduledTaskLogger $scheduledTaskLogger
    ): int {
        $task = $scheduledTaskLogger->startTask(
            taskKey: 'backup_monitor',
            commandName: $this->signature,
            runContext: [
                'wrapped_command' => 'backup:monitor',
            ],
        );

        $backupRun = $backupOrchestrator->beginBackupRun(
            backupType: 'monitor',
            metadata: [
                'wrapped_command' => 'backup:monitor',
            ],
        );

        try {
            $result = $backupCommandRunner->monitorBackups();

            if (($result['exit_code'] ?? self::FAILURE) !== self::SUCCESS) {
                throw new RuntimeException($result['output'] ?: 'The backup:monitor command failed.');
            }

            $backupOrchestrator->completeBackupRun(
                $backupRun,
                statusPayload: [
                    'wrapped_command' => 'backup:monitor',
                    'exit_code' => $result['exit_code'],
                    'output' => $result['output'],
                ],
                metadata: [
                    'monitor_completed' => true,
                ],
            );

            $scheduledTaskLogger->markSuccess(
                $task,
                'Backup monitoring completed successfully.',
                [
                    'backup_type' => 'monitor',
                ],
                self::SUCCESS
            );

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $backupOrchestrator->failBackupRun(
                $backupRun,
                $throwable,
                statusPayload: [
                    'wrapped_command' => 'backup:monitor',
                ],
            );

            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Backup monitoring failed.',
                [
                    'backup_type' => 'monitor',
                ],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}
