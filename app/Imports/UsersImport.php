<?php

namespace App\Imports;

use App\Models\ImportLog;
use App\Models\User;
use App\Services\UserImportService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;

class UsersImport implements ToCollection, WithHeadingRow, WithValidation, SkipsOnFailure, WithBatchInserts, WithChunkReading
{
    use Importable, SkipsFailures;

    private const CHUNK_SIZE = 1000;

    public function __construct(
        private readonly int $importLogId,
        private readonly string $duplicateAction,
        private readonly string $role,
        private readonly string $defaultPasswordHash
    ) {
    }

    public function collection(Collection $rows): void
    {
        $this->processChunk($rows);
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
        ];
    }

    public function batchSize(): int
    {
        return self::CHUNK_SIZE;
    }

    public function chunkSize(): int
    {
        return self::CHUNK_SIZE;
    }

    public function onFailure(Failure ...$failures): void
    {
        $serializedFailures = [];

        foreach ($failures as $failure) {
            $serializedFailures[] = [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
                'values' => $failure->values(),
            ];
        }

        app(UserImportService::class)->appendFailures(
            ImportLog::findOrFail($this->importLogId),
            $serializedFailures
        );
    }

    private function processChunk(Collection $rows): void
    {
        $importLog = ImportLog::findOrFail($this->importLogId);
        $successfulCount = 0;

        foreach ($rows as $row) {
            $email = strtolower(trim((string) $row['email']));
            $name = trim((string) $row['name']);

            $existingUser = User::withTrashed()->where('email', $email)->first();

            if ($existingUser) {
                if ($existingUser->trashed()) {
                    app(UserImportService::class)->appendFailures($importLog, [[
                        'row' => null,
                        'attribute' => 'email',
                        'errors' => ['Cannot import into a soft-deleted user record.'],
                        'values' => ['email' => $email, 'name' => $name],
                    ]]);

                    continue;
                }

                if ($this->duplicateAction === 'update') {
                    $existingUser->update([
                        'name' => $name,
                        'role' => $this->role,
                        'must_change_password' => true,
                    ]);
                    $successfulCount++;
                }

                continue;
            }

            User::create([
                'name' => $name,
                'email' => $email,
                'password' => $this->defaultPasswordHash,
                'role' => $this->role,
                'must_change_password' => true,
                'email_verified_at' => now(),
            ]);

            $successfulCount++;
        }

        app(UserImportService::class)->incrementProgress($importLog, $rows->count(), $successfulCount);
    }
}
