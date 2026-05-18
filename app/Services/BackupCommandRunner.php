<?php

namespace App\Services;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

class BackupCommandRunner
{
    public function runBackup(bool $disableNotifications = false): array
    {
        return $this->execute(
            'backup:run',
            $disableNotifications ? ['--disable-notifications'] : []
        );
    }

    public function cleanBackups(): array
    {
        return $this->execute('backup:clean');
    }

    public function monitorBackups(): array
    {
        return $this->execute('backup:monitor');
    }

    public function findLatestBackupArtifact(?string $disk = null): array
    {
        $diskName = $disk ?? config('backup.backup.destination.disks.0', 'local');
        $files = collect(Storage::disk($diskName)->allFiles())
            ->filter(fn (string $path) => str_ends_with(strtolower($path), '.zip'))
            ->sortByDesc(fn (string $path) => Storage::disk($diskName)->lastModified($path))
            ->values();

        $latestPath = $files->first();

        if (! $latestPath) {
            return [
                'storage_disk' => $diskName,
                'archive_path' => null,
                'archive_size_bytes' => null,
            ];
        }

        return [
            'storage_disk' => $diskName,
            'archive_path' => $latestPath,
            'archive_size_bytes' => Storage::disk($diskName)->size($latestPath),
        ];
    }

    private function execute(string $command, array $arguments = []): array
    {
        $parameterBag = ['--no-interaction' => true];

        foreach ($arguments as $argument) {
            $parameterBag[$argument] = true;
        }

        $exitCode = Artisan::call($command, $parameterBag);

        return [
            'exit_code' => $exitCode,
            'output' => trim(Artisan::output()),
        ];
    }
}
