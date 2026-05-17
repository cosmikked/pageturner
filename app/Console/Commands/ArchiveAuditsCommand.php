<?php

namespace App\Console\Commands;

use App\Models\Audit;
use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ArchiveAuditsCommand extends Command
{
    protected $signature = 'audit:archive';

    protected $description = 'Archive audit logs older than one year and remove them from the live table.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $cutoff = now()->subYear();
        $archiveDisk = 'local';
        $archivePath = 'maintenance/audit-archives/audits-' . now()->format('YmdHis') . '.json.gz';

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'audit_archive',
            commandName: $this->signature,
            runContext: [
                'cutoff' => $cutoff->toDateTimeString(),
                'archive_disk' => $archiveDisk,
                'archive_path' => $archivePath,
            ],
        );

        try {
            $rows = Audit::query()
                ->where('created_at', '<', $cutoff)
                ->orderBy('created_at')
                ->get();

            if ($rows->isEmpty()) {
                $scheduledTaskLogger->markSuccess(
                    $task,
                    'No audit rows required archiving.',
                    [
                        'archived_rows' => 0,
                        'deleted_rows' => 0,
                    ],
                    self::SUCCESS
                );

                $this->info('No audit rows required archiving.');

                return self::SUCCESS;
            }

            $payload = $rows->map(fn (Audit $audit) => [
                'id' => $audit->id,
                'user_type' => $audit->user_type,
                'user_id' => $audit->user_id,
                'event' => $audit->event,
                'auditable_type' => $audit->auditable_type,
                'auditable_id' => $audit->auditable_id,
                'old_values' => $audit->old_values,
                'new_values' => $audit->new_values,
                'url' => $audit->url,
                'ip_address' => $audit->ip_address,
                'user_agent' => $audit->user_agent,
                'tags' => $audit->tags,
                'created_at' => optional($audit->created_at)->toISOString(),
                'updated_at' => optional($audit->updated_at)->toISOString(),
            ])->values()->all();

            $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

            if ($json === false) {
                throw new \RuntimeException('Failed to encode audit archive payload.');
            }

            $compressed = gzencode($json, 9);

            if ($compressed === false) {
                throw new \RuntimeException('Failed to compress audit archive payload.');
            }

            Storage::disk($archiveDisk)->put($archivePath, $compressed);

            if (!Storage::disk($archiveDisk)->exists($archivePath)) {
                throw new \RuntimeException("Audit archive [{$archivePath}] was not written.");
            }

            $deleted = Audit::query()
                ->whereIn('id', $rows->pluck('id'))
                ->delete();

            $scheduledTaskLogger->markSuccess(
                $task,
                "Archived {$deleted} audit row(s).",
                [
                    'archived_rows' => $rows->count(),
                    'deleted_rows' => $deleted,
                    'archive_path' => $archivePath,
                    'date_range' => [
                        'from' => optional($rows->first()->created_at)->toDateTimeString(),
                        'to' => optional($rows->last()->created_at)->toDateTimeString(),
                    ],
                ],
                self::SUCCESS
            );

            $this->info("Archived {$deleted} audit row(s).");

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Audit archive failed.',
                [
                    'archive_path' => $archivePath,
                ],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}