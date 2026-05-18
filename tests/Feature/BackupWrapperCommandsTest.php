<?php

use App\Enums\OperationalLogStatus;
use App\Models\BackupMonitoring;
use App\Models\ScheduledTask;
use App\Services\BackupCommandRunner;
use Illuminate\Support\Facades\Artisan;

it('logs successful scheduled backup wrapper runs', function () {
    $runner = Mockery::mock(BackupCommandRunner::class);
    $runner->shouldReceive('runBackup')->once()->with(false)->andReturn([
        'exit_code' => 0,
        'output' => 'Backup completed.',
    ]);
    $runner->shouldReceive('findLatestBackupArtifact')->once()->andReturn([
        'storage_disk' => 'local',
        'archive_path' => 'Laravel/app-backup.zip',
        'archive_size_bytes' => 4096,
    ]);

    $this->app->instance(BackupCommandRunner::class, $runner);

    $exitCode = Artisan::call('ops:backup-run');

    expect($exitCode)->toBe(0);

    $task = ScheduledTask::query()->where('task_key', 'backup_run')->latest()->first();
    $backupRun = BackupMonitoring::query()->where('backup_type', 'scheduled_daily')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['archive_path'])->toBe('Laravel/app-backup.zip')
        ->and($backupRun)->not->toBeNull()
        ->and($backupRun->status)->toBe(OperationalLogStatus::Completed)
        ->and($backupRun->archive_path)->toBe('Laravel/app-backup.zip')
        ->and($backupRun->archive_size_bytes)->toBe(4096);
});

it('logs successful backup cleanup wrapper runs', function () {
    $runner = Mockery::mock(BackupCommandRunner::class);
    $runner->shouldReceive('cleanBackups')->once()->andReturn([
        'exit_code' => 0,
        'output' => 'Cleanup complete.',
    ]);

    $this->app->instance(BackupCommandRunner::class, $runner);

    $exitCode = Artisan::call('ops:backup-clean');

    expect($exitCode)->toBe(0);

    $task = ScheduledTask::query()->where('task_key', 'backup_clean')->latest()->first();
    $backupRun = BackupMonitoring::query()->where('backup_type', 'cleanup')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($backupRun)->not->toBeNull()
        ->and($backupRun->status)->toBe(OperationalLogStatus::Completed)
        ->and($backupRun->metadata['cleanup_completed'])->toBeTrue();
});

it('logs failed backup monitor wrapper runs', function () {
    $runner = Mockery::mock(BackupCommandRunner::class);
    $runner->shouldReceive('monitorBackups')->once()->andReturn([
        'exit_code' => 1,
        'output' => 'Backups are unhealthy.',
    ]);

    $this->app->instance(BackupCommandRunner::class, $runner);

    $exitCode = Artisan::call('ops:backup-monitor');

    expect($exitCode)->toBe(1);

    $task = ScheduledTask::query()->where('task_key', 'backup_monitor')->latest()->first();
    $backupRun = BackupMonitoring::query()->where('backup_type', 'monitor')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Failed)
        ->and($task->error_summary)->toBe('Backups are unhealthy.')
        ->and($backupRun)->not->toBeNull()
        ->and($backupRun->status)->toBe(OperationalLogStatus::Failed)
        ->and($backupRun->failure_message)->toBe('Backups are unhealthy.');
});
