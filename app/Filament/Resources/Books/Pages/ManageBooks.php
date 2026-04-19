<?php

namespace App\Filament\Resources\Books\Pages;

use App\Exports\BooksExport;
use App\Filament\Resources\Books\BookResource;
use App\Http\Controllers\BookExportController;
use App\Imports\BooksImport;
use App\Jobs\ImportBooksJob;
use App\Models\Category;
use Exception;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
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

            // IMPORT ACTION 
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
                }), 
            
            // EXPORT ACTION
            Action::make('export_books')
                ->label('Export Books')
                ->icon('heroicon-o-arrow-down-tray')
                ->form([
                    Select::make('format')
                        ->label('Export Format')
                        ->options([
                            'xlsx' => 'Excel (XLSX)',
                            'csv' => 'CSV',
                        ])
                        ->default('xlsx')
                        ->required(),  

                    // FILTERS
                    Select::make('categories')
                        ->label('Categories')
                        ->options(Category::all()->pluck('name', 'id'))
                        ->multiple()
                        ->preload(),
                    
                    Select::make('stock_status')
                        ->label('Stock Status')
                        ->options([
                            'in_stock' => 'In Stock',
                            'low_stock' => 'Low Stock',
                            'out_of_stock' => 'Out of Stock',
                        ]),
                    
                    TextInput::make('price_min')
                        ->label('Min Price')
                        ->numeric()
                        ->minValue(0),
                    
                    TextInput::make('price_max')
                        ->label('Max Price')
                        ->numeric()
                        ->minValue(0),

                    DatePicker::make('date_from')
                        ->label('Published From'),
        
                    DatePicker::make('date_to')
                        ->label('Published To'),
                ])
                ->action(function (array $data) {
                    // $format = $data['format'];
                    // dd($data);
                    // redirect()->route('books.export', array_filter($data));
                    app(BookExportController::class)->export($data);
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
