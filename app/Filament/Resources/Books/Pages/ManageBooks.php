<?php

namespace App\Filament\Resources\Books\Pages;

use App\Filament\Resources\Books\BookResource;
use App\Imports\BooksImport;
use App\Jobs\ImportBooksJob;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class ManageBooks extends ManageRecords
{
    protected static string $resource = BookResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
            Action::make('import_books')
                ->label('Import Books')
                ->icon('heroicon-o-arrow-up-tray')
                ->form([
                    FileUpload::make('file')
                        ->required()
                        ->disk('local')
                        ->directory('imports'),
                    // toggle 
                    Select::make('duplicate_action')
                        ->label('If duplicate ISBN found')
                        ->options([
                            'skip' => 'Skip the row',
                            'update' => 'Update existing book',
                        ])
                        ->default('skip')
                        ->required(),
                ])
                ->action(function (array $data) : void {
                    // dd($data);
                    $filePath = Storage::disk('local')->path($data['file']);
                    $duplicateAction = $data['duplicate_action'];

                    try {
                        $fileSize = Storage::disk('local')->size($data['file']);
                        $rowCount = $this->estimateRowCount($fileSize);

                        if($rowCount > 1000) {
                            ImportBooksJob::dispatch($filePath, $duplicateAction, Auth::id());
                            $this->showProgressNotification();
                        } else {
                            $import = new BooksImport($duplicateAction);
                            $import->import($filePath);
                        
                            if(!empty($import->getFailures())) {
                                $this->showFailureNotification($import->getFailures());
                                return;
                            }

                            $this->showSuccessNotification();
                        }
                    } catch (Exception $e) {
                        Notification::make()
                            ->title('Failure')
                            ->body("Book import unsuccessful. \n{$e->getMessage()}")
                            ->danger()
                            ->duration(5000)
                            ->send();
                    }
                })
        ];
    }

    private function estimateRowCount(int $fileSize) : int 
    {
         // Rough estimate: ~100 bytes per row
        return intval($fileSize / 100);
    }

    private function showFailureNotification(array $failures): void
    {
        $failureMessages = [];
        foreach ($failures as $failure) {
            $failureMessages[] = "Row {$failure['row']} at column {$failure['attribute']}: {$failure['errors'][0]}";
        }

        Notification::make()
            ->title('Failure')
            ->body("Book import unsuccessful.\n\n" . implode("\n", $failureMessages))
            ->danger()
            ->duration(5000)
            ->send();
    }

    private function showSuccessNotification() : void {
        Notification::make()
            ->title('Success')
            ->body('Books imported successfully!')
            ->success() 
            ->send();
    }

    private function showProgressNotification() : void 
    {
        Notification::make()
            ->title('Import Started')
            ->body('Your file is being processed. You\'ll be notified when complete.')
            ->info()
            ->send();
    }


}
