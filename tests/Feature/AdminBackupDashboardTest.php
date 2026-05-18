<?php

use App\Enums\OperationalLogStatus;
use App\Models\BackupMonitoring;
use App\Models\ScheduledTask;
use App\Models\User;
use App\Services\BackupCommandRunner;

it('shows backup status widgets on the data management dashboard and keeps them off the business dashboard', function () {
    $admin = User::factory()->admin()->create();

    BackupMonitoring::create([
        'backup_type' => 'scheduled_daily',
        'storage_disk' => 'local',
        'archive_path' => 'backups/daily.zip',
        'archive_size_bytes' => 1024,
        'status' => OperationalLogStatus::Completed,
        'verification_status' => OperationalLogStatus::Completed->value,
        'health_status' => OperationalLogStatus::Completed->value,
        'started_at' => now()->subHour(),
        'finished_at' => now()->subHour()->addMinutes(5),
    ]);

    BackupMonitoring::create([
        'backup_type' => 'monitor',
        'storage_disk' => 'local',
        'status' => OperationalLogStatus::Completed,
        'verification_status' => OperationalLogStatus::Completed->value,
        'health_status' => OperationalLogStatus::Completed->value,
        'started_at' => now()->subMinutes(30),
        'finished_at' => now()->subMinutes(29),
    ]);

    ScheduledTask::create([
        'task_key' => 'backup_monitor',
        'command_name' => 'ops:backup-monitor',
        'status' => OperationalLogStatus::Failed,
        'error_summary' => 'Backup monitor failed.',
        'started_at' => now()->subMinutes(10),
        'finished_at' => now()->subMinutes(9),
    ]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('Data Management')
        ->assertDontSee('Run Backup Now')
        ->assertDontSee('Latest Backup')
        ->assertDontSee('Recent Failed Maintenance Tasks');

    $this->actingAs($admin)
        ->get(route('admin.data-management.index'))
        ->assertOk()
        ->assertSee('Business Dashboard')
        ->assertSee('Run Backup Now')
        ->assertSee('Latest Backup')
        ->assertSee('Last Successful Backup')
        ->assertSee('Latest Monitor Result')
        ->assertSee('Recent Failed Maintenance Tasks');
});

it('lets admins trigger a manual backup from the dashboard', function () {
    $runner = Mockery::mock(BackupCommandRunner::class);
    $runner->shouldReceive('runBackup')->once()->with(true)->andReturn([
        'exit_code' => 0,
        'output' => 'Backup completed.',
    ]);
    $runner->shouldReceive('findLatestBackupArtifact')->once()->andReturn([
        'storage_disk' => 'local',
        'archive_path' => 'Laravel/manual-backup.zip',
        'archive_size_bytes' => 2048,
    ]);

    $this->app->instance(BackupCommandRunner::class, $runner);

    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.backups.run'))
        ->assertRedirect(route('admin.data-management.index'));

    $task = ScheduledTask::query()->where('task_key', 'manual_backup_run')->latest()->first();
    $backupRun = BackupMonitoring::query()->where('backup_type', 'manual')->latest()->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->initiated_by)->toBe($admin->id)
        ->and($backupRun)->not->toBeNull()
        ->and($backupRun->status)->toBe(OperationalLogStatus::Completed)
        ->and($backupRun->initiated_by)->toBe($admin->id)
        ->and($backupRun->archive_path)->toBe('Laravel/manual-backup.zip');
});

it('blocks non admins from the manual backup route', function () {
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)
        ->post(route('admin.backups.run'))
        ->assertNotFound();
});
