<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Models\ScheduledTask;
use Throwable;

class ScheduledTaskLogger
{
    public function startTask(
        string $taskKey,
        string $commandName,
        array $runContext = [],
        ?int $initiatedBy = null
    ): ScheduledTask {
        return ScheduledTask::create([
            'initiated_by' => $initiatedBy,
            'task_key' => $taskKey,
            'command_name' => $commandName,
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
            'run_context' => $runContext,
        ]);
    }

    public function markSuccess(
        ScheduledTask $task,
        ?string $message = null,
        array $statusPayload = [],
        int $exitCode = 0
    ): ScheduledTask {
        $finishedAt = now();

        $task->update([
            'status' => OperationalLogStatus::Completed,
            'exit_code' => $exitCode,
            'duration_ms' => $this->durationInMilliseconds($task, $finishedAt),
            'message' => $message,
            'status_payload' => $statusPayload,
            'finished_at' => $finishedAt,
        ]);

        return $task->fresh();
    }

    public function markFailure(
        ScheduledTask $task,
        Throwable $throwable,
        ?string $message = null,
        array $statusPayload = [],
        int $exitCode = 1
    ): ScheduledTask {
        $finishedAt = now();

        $task->update([
            'status' => OperationalLogStatus::Failed,
            'exit_code' => $exitCode,
            'duration_ms' => $this->durationInMilliseconds($task, $finishedAt),
            'message' => $message,
            'error_summary' => $throwable->getMessage(),
            'status_payload' => $statusPayload,
            'finished_at' => $finishedAt,
        ]);

        return $task->fresh();
    }

    private function durationInMilliseconds(ScheduledTask $task, \DateTimeInterface $finishedAt): int
    {
        $duration = $task->started_at?->diffInMilliseconds($finishedAt) ?? 0;

        return max(0, (int) round($duration));
    }
}
