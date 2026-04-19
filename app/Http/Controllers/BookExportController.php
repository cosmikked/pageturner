<?php

namespace App\Http\Controllers;

use App\Exports\BooksExport;
use App\Jobs\ExportBooksJob;
use App\Models\Book;
use Exception;
use Filament\Notifications\Notification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

class BookExportController extends Controller
{
    public function export()
    {
        $filters = request()->query();
        $format = $filters['format'] ?? 'xlsx';

        try {
            $count = $this->getFilteredBooksCount($filters);

            if($count > 1000) {
                // dd('Books are more than 1000');
                ExportBooksJob::dispatch($format, $filters, Auth::user()->id);

                Notification::make()
                    ->title('Export Queued')
                    ->body("Your export of $count books is being processed. You'll be notified when ready.")
                    ->info()
                    ->send();

                // return back();
                return back();
            } 

            $fileName = 'books.' . $format;
            return Excel::download(new BooksExport($filters), $fileName);

        } catch (Exception $e) {
            dd('You went here');
            Notification::make()
                ->title('Export Failed')
                ->body("Export unsuccessful: {$e->getMessage()}")
                ->danger()
                ->send();

            return back();
        }
    }

    public function download(string $fileName) 
    {
        $filePath = 'exports/' . $fileName;

        if(!Storage::disk('local')->exists($filePath)) {
            abort(404);
        }

        return response()->download(
            Storage::disk('local')->path($filePath),
            $fileName
        );
    }

    private function getFilteredBooksCount(array $filters) 
    {
        $query = Book::with('category');

        if (!empty($filters['categories'])) {
            $query->whereIn('category_id', $filters['categories']);
        }

        if (!empty($filters['price_min'])) {
            $query->where('price', '>=', $filters['price_min']);
        }

        if (!empty($filters['price_max'])) {
            $query->where('price', '<=', $filters['price_max']);
        }

        if (!empty($filters['stock_status'])) {
            match($filters['stock_status']) {
                'in_stock' => $query->where('stock_quantity', '>', 0),
                'low_stock' => $query->whereBetween('stock_quantity', [1, 10]),
                'out_of_stock' => $query->where('stock_quantity', 0),
            };
        }

        if (!empty($filters['date_from'])) {
            $query->where('publication_year', '>=', substr($filters['date_from'], 0, 4));
        }

        if (!empty($filters['date_to'])) {
            $query->where('publication_year', '<=', substr($filters['date_to'], 0, 4));
        }

        return $query->count();
    }
}
