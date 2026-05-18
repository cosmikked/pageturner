<?php

namespace App\Console\Commands;

use App\Services\ScheduledTaskLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Throwable;

class RotateLogsCommand extends Command
{
    protected $signature = 'log:rotate';

    protected $description = 'Archive and compress old Laravel log files.';

    public function handle(ScheduledTaskLogger $scheduledTaskLogger): int
    {
        $logDirectory = storage_path('logs');
        $archiveDisk = 'local';
        $archiveDirectory = 'maintenance/log-archives/' . now()->format('Y/m');

        $task = $scheduledTaskLogger->startTask(
            taskKey: 'log_rotate',
            commandName: $this->signature,
            runContext: [
                'log_directory' => $logDirectory,
                'archive_disk' => $archiveDisk,
                'archive_directory' => $archiveDirectory,
            ],
        );

        try {
            $logFiles = collect(File::files($logDirectory))
                ->filter(fn ($file) => $file->getExtension() === 'log' && $file->getFilename() !== 'laravel.log')
                ->sortByDesc(fn ($file) => $file->getMTime())
                ->values();

            if ($logFiles->count() <= 1) {
                $scheduledTaskLogger->markSuccess(
                    $task,
                    'No old log files needed rotation.',
                    [
                        'archived_files' => 0,
                        'deleted_files' => 0,
                    ],
                    self::SUCCESS
                );

                $this->info('No old log files needed rotation.');

                return self::SUCCESS;
            }

            $filesToArchive = $logFiles->slice(1);
            $archivedCount = 0;
            $deletedCount = 0;
            $archivePaths = [];

            foreach ($filesToArchive as $file) {
                $originalPath = $file->getRealPath();
                $originalName = $file->getFilename();
                $archivePath = $archiveDirectory . '/' . $originalName . '.' . now()->format('YmdHis') . '.gz';

                $compressed = gzencode(File::get($originalPath), 9);

                if ($compressed === false) {
                    throw new \RuntimeException("Failed to compress log file [{$originalName}].");
                }

                Storage::disk($archiveDisk)->put($archivePath, $compressed);

                if (!Storage::disk($archiveDisk)->exists($archivePath)) {
                    throw new \RuntimeException("Archive file [{$archivePath}] was not written.");
                }

                File::delete($originalPath);

                $archivedCount++;
                $deletedCount++;
                $archivePaths[] = $archivePath;
            }

            $scheduledTaskLogger->markSuccess(
                $task,
                "Archived {$archivedCount} old log file(s).",
                [
                    'archived_files' => $archivedCount,
                    'deleted_files' => $deletedCount,
                    'archive_paths' => $archivePaths,
                ],
                self::SUCCESS
            );

            $this->info("Archived {$archivedCount} old log file(s).");

            return self::SUCCESS;
        } catch (Throwable $throwable) {
            $scheduledTaskLogger->markFailure(
                $task,
                $throwable,
                'Log rotation failed.',
                [],
                self::FAILURE
            );

            report($throwable);

            return self::FAILURE;
        }
    }
}
