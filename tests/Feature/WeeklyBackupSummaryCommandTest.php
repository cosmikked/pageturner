<?php

use App\Enums\OperationalLogStatus;
use App\Mail\WeeklyBackupSummaryMail;
use App\Models\BackupMonitoring;
use App\Models\ScheduledTask;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;

it('sends the weekly backup summary email and logs the run', function () {
    Mail::fake();

    config()->set('backup.notifications.mail.to', 'ops@example.com');

    BackupMonitoring::create([
        'backup_type' => 'scheduled_daily',
        'storage_disk' => 'local',
        'archive_path' => 'backups/daily-1.zip',
        'archive_size_bytes' => 2048,
        'status' => OperationalLogStatus::Completed,
        'verification_status' => OperationalLogStatus::Completed->value,
        'health_status' => OperationalLogStatus::Completed->value,
        'started_at' => now()->subDays(2),
        'finished_at' => now()->subDays(2)->addMinutes(5),
        'metadata' => ['trigger' => 'scheduler'],
    ]);

    BackupMonitoring::create([
        'backup_type' => 'monitor',
        'storage_disk' => 's3',
        'status' => OperationalLogStatus::Failed,
        'verification_status' => OperationalLogStatus::Failed->value,
        'health_status' => OperationalLogStatus::Failed->value,
        'failure_message' => 'Cloud destination unavailable.',
        'started_at' => now()->subDay(),
        'finished_at' => now()->subDay()->addMinutes(1),
        'metadata' => ['trigger' => 'scheduler'],
    ]);

    $exitCode = Artisan::call('reports:send-weekly-backup-summary');

    expect($exitCode)->toBe(0);

    Mail::assertSent(WeeklyBackupSummaryMail::class, function (WeeklyBackupSummaryMail $mail) {
        return $mail->hasTo('ops@example.com')
            && $mail->summary['total_runs'] === 2
            && $mail->summary['successful_runs'] === 1
            && $mail->summary['failed_runs'] === 1;
    });

    $task = ScheduledTask::query()
        ->where('task_key', 'weekly_backup_summary')
        ->latest()
        ->first();

    expect($task)->not->toBeNull()
        ->and($task->status)->toBe(OperationalLogStatus::Completed)
        ->and($task->status_payload['recipient'])->toBe('ops@example.com')
        ->and($task->status_payload['total_runs'])->toBe(2);
});
