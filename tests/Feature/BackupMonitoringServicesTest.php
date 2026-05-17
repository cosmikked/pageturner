<?php

use App\Enums\OperationalLogStatus;
use App\Models\BackupMonitoring;
use App\Models\User;
use App\Services\BackupMonitoringLogger;
use App\Services\BackupOrchestrator;

it('starts backup monitoring runs with processing status and backup metadata', function () {
    config()->set('backup.backup.destination.disks', ['local', 's3']);

    $admin = User::factory()->admin()->create();
    $logger = app(BackupMonitoringLogger::class);

    $backupRun = $logger->startRun(
        backupType: 'scheduled_daily',
        initiatedBy: $admin->id,
        metadata: ['trigger' => 'scheduler']
    );

    expect($backupRun->status)->toBe(OperationalLogStatus::Processing)
        ->and($backupRun->verification_status)->toBe(OperationalLogStatus::Pending->value)
        ->and($backupRun->health_status)->toBe(OperationalLogStatus::Pending->value)
        ->and($backupRun->storage_disk)->toBe('local')
        ->and($backupRun->metadata['target_disks'])->toBe(['local', 's3'])
        ->and($backupRun->metadata['cloud_disk_configured'])->toBeTrue()
        ->and($backupRun->metadata['trigger'])->toBe('scheduler');
});

it('completes backup monitoring runs with archive details', function () {
    $logger = app(BackupMonitoringLogger::class);

    $backupRun = BackupMonitoring::create([
        'backup_type' => 'manual',
        'storage_disk' => 'local',
        'status' => OperationalLogStatus::Processing,
        'verification_status' => OperationalLogStatus::Pending->value,
        'health_status' => OperationalLogStatus::Pending->value,
        'started_at' => now()->subMinute(),
        'metadata' => ['trigger' => 'dashboard'],
    ]);

    $completedRun = $logger->markSuccess(
        $backupRun,
        archivePath: 'backups/manual-1.zip',
        archiveSizeBytes: 1024,
        statusPayload: ['files_count' => 3],
        metadata: ['cloud_upload' => 'skipped']
    );

    expect($completedRun->status)->toBe(OperationalLogStatus::Completed)
        ->and($completedRun->verification_status)->toBe(OperationalLogStatus::Completed->value)
        ->and($completedRun->health_status)->toBe(OperationalLogStatus::Completed->value)
        ->and($completedRun->archive_path)->toBe('backups/manual-1.zip')
        ->and($completedRun->archive_size_bytes)->toBe(1024)
        ->and($completedRun->status_payload['files_count'])->toBe(3)
        ->and($completedRun->metadata['cloud_upload'])->toBe('skipped')
        ->and($completedRun->finished_at)->not->toBeNull();
});

it('fails backup monitoring runs through the orchestrator', function () {
    $orchestrator = app(BackupOrchestrator::class);

    $backupRun = $orchestrator->beginBackupRun(
        backupType: 'monitor',
        metadata: ['trigger' => 'scheduler'],
        storageDisk: 'local'
    );

    $failedRun = $orchestrator->failBackupRun(
        $backupRun,
        'Cloud backup destination is unavailable.',
        statusPayload: ['cloud_attempted' => true],
        metadata: ['cloud_upload' => 'failed']
    );

    expect($failedRun->status)->toBe(OperationalLogStatus::Failed)
        ->and($failedRun->verification_status)->toBe(OperationalLogStatus::Failed->value)
        ->and($failedRun->health_status)->toBe(OperationalLogStatus::Failed->value)
        ->and($failedRun->failure_message)->toBe('Cloud backup destination is unavailable.')
        ->and($failedRun->status_payload['cloud_attempted'])->toBeTrue()
        ->and($failedRun->metadata['cloud_upload'])->toBe('failed');
});
