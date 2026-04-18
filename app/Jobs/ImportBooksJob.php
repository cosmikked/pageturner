<?php

namespace App\Jobs;

use App\Imports\BooksImport;
use App\Models\User;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;

class ImportBooksJob implements ShouldQueue
{
    use Queueable, InteractsWithQueue, SerializesModels;

    /**
     * Create a new job instance.
     */
    public function __construct(
        public string $filePath,
        public string $duplicateAction = 'skip',
        public int $userId = 0
    )
    {}

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $import = new BooksImport($this->duplicateAction);
        $import->import($this->filePath);

        $user = User::findOrFail($this->userId);

        if(!empty($import->getFailures())) {
            $failureMessages = [];
            foreach($import->getFailures() as $failure) {
                $failureMessages[] = "Row {$failure['row']}: {$failure['errors'][0]}";
            }

            Notification::make()
                ->title('Import Failed')
                ->body("Some rows failed.\n\n" . implode("\n", array_slice($failureMessages, 0, 5)))
                ->danger()
                ->sendToDatabase($user);
        } else {
            Notification::make()
                ->title('Import Successful')
                ->body('Books imported successfully!')
                ->success()
                ->sendToDatabase($user);
        }
    }
}
