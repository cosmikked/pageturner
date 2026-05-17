<?php

namespace App\Console\Commands;

use App\Models\Order;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Throwable;

class CleanupPendingOrdersCommand extends Command
{
    protected $signature = 'order:cleanup-pending';

    protected $description = 'Cancel pending orders older than 24 hours.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $cutoff = now()->subDay();

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'order_cleanup_pending',
            commandName: $this->signature,
            runContext: [
                'cutoff' => $cutoff->toDateTimeString(),
            ],
        );

        try {
            $affected = Order::query()
                ->where('status', 'pending')
                ->where('created_at', '<', $cutoff)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);

            $scheduledTaskLogger->markSuccess(
                $task,
                "Cancelled {$affected} pending order(s) older than 24 hours.",
                [
                    'cancelled_orders' => $affected,
                    'cutoff' => $cutoff->toDateTimeString(),
                ],
                self::SUCCESS
            );

            $this->info("Cancelled {$affected} pending order(s).");

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Pending order cleanup failed.',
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