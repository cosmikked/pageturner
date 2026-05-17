<?php

namespace App\Console\Commands;

use App\Enums\OperationalLogStatus;
use App\Mail\WeeklyBackupSummaryMail;
use App\Models\BackupMonitoring;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendWeeklyBackupSummaryCommand extends Command
{
    protected $signature = 'reports:send-weekly-backup-summary';

    protected $description = 'Send the weekly backup summary email.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $periodStart = now()->subDays(7)->startOfDay();
        $periodEnd = now()->endOfDay();

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'weekly_backup_summary',
            commandName: $this->signature,
            runContext: [
                'period_start' => $periodStart->toDateTimeString(),
                'period_end' => $periodEnd->toDateTimeString(),
            ],
        );

        try {
            $runs = BackupMonitoring::query()
                ->whereBetween('created_at', [$periodStart, $periodEnd])
                ->orderBy('created_at')
                ->get();

            $latestSuccess = $runs
                ->where('status', OperationalLogStatus::Completed)
                ->sortByDesc('finished_at')
                ->first();

            $summary = [
                'period_label' => $periodStart->format('F j, Y').' - '.$periodEnd->format('F j, Y'),
                'total_runs' => $runs->count(),
                'successful_runs' => $runs->where('status', OperationalLogStatus::Completed)->count(),
                'failed_runs' => $runs->where('status', OperationalLogStatus::Failed)->count(),
                'healthy_runs' => $runs->where('health_status', OperationalLogStatus::Completed->value)->count(),
                'unhealthy_runs' => $runs->where('health_status', OperationalLogStatus::Failed->value)->count(),
                'latest_success' => $latestSuccess ? [
                    'backup_type' => $latestSuccess->backup_type,
                    'storage_disk' => $latestSuccess->storage_disk,
                    'archive_path' => $latestSuccess->archive_path,
                    'finished_at' => optional($latestSuccess->finished_at)?->format('F j, Y g:i A'),
                ] : null,
                'disk_breakdown' => $runs
                    ->groupBy('storage_disk')
                    ->map(fn ($group) => $group->count())
                    ->toArray(),
                'recent_failures' => $runs
                    ->where('status', OperationalLogStatus::Failed)
                    ->take(5)
                    ->map(fn ($run) => [
                        'backup_type' => $run->backup_type,
                        'storage_disk' => $run->storage_disk,
                        'finished_at' => optional($run->finished_at)?->format('F j, Y g:i A'),
                        'failure_message' => $run->failure_message,
                    ])
                    ->values()
                    ->all(),
            ];

            $recipient = config('backup.notifications.mail.to');

            Mail::to($recipient)->send(new WeeklyBackupSummaryMail($summary));

            $scheduledTaskLogger->markSuccess(
                $task,
                'Weekly backup summary email sent successfully.',
                [
                    'recipient' => $recipient,
                    'total_runs' => $summary['total_runs'],
                ],
                self::SUCCESS
            );

            $this->info('Weekly backup summary email sent.');

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Weekly backup summary email failed.',
                [],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}
