<?php

namespace App\Console\Commands;

use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class PruneNotificationsCommand extends Command
{
    protected $signature = 'notification:prune';

    protected $description = 'Delete notification records older than 90 days.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $cutoff = now()->subDays(90);

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'notification_prune',
            commandName: $this->signature,
            runContext: [
                'cutoff' => $cutoff->toDateTimeString(),
            ],
        );

        try {
            $deleted = DB::table('notifications')
                ->where('created_at', '<', $cutoff)
                ->delete();

            $scheduledTaskLogger->markSuccess(
                $task,
                "Deleted {$deleted} notification record(s) older than 90 days.",
                [
                    'deleted_notifications' => $deleted,
                    'cutoff' => $cutoff->toDateTimeString(),
                ],
                self::SUCCESS
            );

            $this->info("Deleted {$deleted} notification record(s).");

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Notification pruning failed.',
                [
                    'cutoff' => $cutoff->toDateTimeString(),
                ],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}