<?php

namespace App\Jobs;

use App\Exports\BooksExport;
use App\Models\User;
use Exception;
use Filament\Actions\Action;
// use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\URL;
use Maatwebsite\Excel\Facades\Excel;

class ExportBooksJob implements ShouldQueue
{
    use Queueable;

    private string $format;
    private array $filters;
    private string $userId;

    /**
     * Create a new job instance.
     */
    public function __construct(string $format, array $filters, string $userId)
    {
        $this->format = $format;
        $this->filters = $filters;
        $this->userId = $userId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $user = User::findOrFail($this->userId);
        $fileName = 'books.' . $this->format;
        $filePath = 'exports/' . $fileName;

        try {
            // dd('This was a queued export');
            Excel::store(
                new BooksExport($this->filters),
                $filePath,
                'local'
            ); 

            // $downloadUrl = URL::to('/books/export/' . urlencode($fileName) . '/download');
            $downloadUrl = config('app.url') . '/books/export/' . urlencode($fileName) . '/download'; 

            Notification::make()
                ->title('Export Complete')
                ->body("Your export is ready!")
                ->success()
                ->actions([
                    Action::make('download')
                        ->label('Download')
                        ->button()
                        ->url($downloadUrl)
                ])
                ->sendToDatabase($user);

            // $user->notify(
            // Notification::make()
            //     ->title('Export Ready')
            //     ->body('Your export is complete, you can download it now.')
            //     ->success()
            //     ->actions([
            //         Action::make('download')
            //             ->label('Download')
            //             ->button()
            //             ->url(
            //                 URL::temporarySignedRoute('books.export.download', 
            //                 now()->addMinutes(30), 
            //                 ['fileName' => $fileName])
            //             )
            //             ->openUrlInNewTab(),
            //     ])
            //     ->sendToDatabase($user), // Required to show in UI
            // );
        } catch (Exception $e) {
            Notification::make()
                ->title('Export Failed')
                ->body("Books export failed: {$e->getMessage()}")
                ->danger()
                ->sendToDatabase($user);
        }
    }
}
