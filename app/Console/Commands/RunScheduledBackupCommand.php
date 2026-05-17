<?php

namespace App\Console\Commands;

use App\Services\BackupExecutionService;
use Illuminate\Console\Command;

class RunScheduledBackupCommand extends Command
{
    protected $signature = 'ops:backup-run';

    protected $description = 'Run the configured backup and log the task and monitoring lifecycle.';

    public function handle(
        BackupExecutionService $backupExecutionService,
    ): int {
        $result = $backupExecutionService->runBackup(
            taskKey: 'backup_run',
            commandName: $this->signature,
            backupType: 'scheduled_daily',
            runContext: [
                'wrapped_command' => 'backup:run',
                'scheduled_for' => now()->toDateTimeString(),
            ],
        );

        return $result['exit_code'];
    }
}
