<?php

namespace App\Console\Commands;

use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class CleanupSessionsCommand extends Command
{
    protected $signature = 'session:cleanup';

    protected $description = 'Delete expired database sessions.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $lifetimeMinutes = (int) config('session.lifetime', 120);
        $cutoffTimestamp = now()->subMinutes($lifetimeMinutes)->timestamp;
        $sessionTable = config('session.table', 'sessions');

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'session_cleanup',
            commandName: $this->signature,
            runContext: [
                'session_table' => $sessionTable,
                'lifetime_minutes' => $lifetimeMinutes,
                'cutoff_timestamp' => $cutoffTimestamp,
            ],
        );

        try {
            $deleted = DB::table($sessionTable)
                ->where('last_activity', '<', $cutoffTimestamp)
                ->delete();

            $scheduledTaskLogger->markSuccess(
                $task,
                "Deleted {$deleted} expired session(s).",
                [
                    'deleted_sessions' => $deleted,
                    'session_table' => $sessionTable,
                    'lifetime_minutes' => $lifetimeMinutes,
                ],
                self::SUCCESS
            );

            $this->info("Deleted {$deleted} expired session(s).");

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Session cleanup failed.',
                [
                    'session_table' => $sessionTable,
                    'lifetime_minutes' => $lifetimeMinutes,
                ],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}