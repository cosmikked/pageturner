<?php

namespace App\Services;

use App\Enums\OperationalLogStatus;
use App\Exports\BooksExport;
use App\Exports\RowsExport;
use App\Models\Book;
use App\Models\ExportLog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BookExportService
{
    public function __construct(
        private readonly AuditTrailService $auditTrailService,
        private readonly AdminTaskNotificationService $notificationService
    ) {
    }

    public const LARGE_EXPORT_THRESHOLD = 1000;

    public const AVAILABLE_COLUMNS = [
        'id' => 'ID',
        'title' => 'Title',
        'author' => 'Author',
        'isbn' => 'ISBN',
        'price' => 'Price',
        'stock_quantity' => 'Stock',
        'description' => 'Description',
        'publication_year' => 'Publication Year',
        'category' => 'Category',
    ];

    public function normalizeFilters(array $validated): array
    {
        return array_filter([
            'categories' => $validated['categories'] ?? [],
            'price_min' => $validated['price_min'] ?? null,
            'price_max' => $validated['price_max'] ?? null,
            'stock_status' => $validated['stock_status'] ?? null,
            'date_from' => $validated['date_from'] ?? null,
            'date_to' => $validated['date_to'] ?? null,
        ], static fn ($value) => ! ($value === null || $value === [] || $value === ''));
    }

    public function normalizeColumns(array $columns): array
    {
        $availableColumns = array_keys(self::AVAILABLE_COLUMNS);
        $normalized = array_values(array_unique(array_values(array_intersect($columns, $availableColumns))));

        return $normalized !== [] ? $normalized : array_keys(self::AVAILABLE_COLUMNS);
    }

    public function buildFilteredQuery(array $filters): Builder
    {
        $query = Book::query()->with('category');

        if (! empty($filters['categories'])) {
            $query->whereIn('category_id', $filters['categories']);
        }

        if (! empty($filters['price_min'])) {
            $query->where('price', '>=', $filters['price_min']);
        }

        if (! empty($filters['price_max'])) {
            $query->where('price', '<=', $filters['price_max']);
        }

        if (! empty($filters['stock_status'])) {
            match ($filters['stock_status']) {
                'in_stock' => $query->where('stock_quantity', '>', 0),
                'low_stock' => $query->whereBetween('stock_quantity', [1, 10]),
                'out_of_stock' => $query->where('stock_quantity', 0),
            };
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('created_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('created_at', '<=', $filters['date_to']);
        }

        return $query->orderBy('id');
    }

    public function countRecords(array $filters): int
    {
        return $this->buildFilteredQuery($filters)->count();
    }

    public function createLog(int $userId, string $format, array $filters, array $columns, int $recordCount): ExportLog
    {
        return ExportLog::create([
            'user_id' => $userId,
            'export_type' => 'books',
            'file_format' => $format,
            'filters' => $filters,
            'selected_columns' => $columns,
            'status' => OperationalLogStatus::Pending,
            'record_count' => $recordCount,
            'storage_disk' => 'local',
            'metadata' => [
                'threshold' => self::LARGE_EXPORT_THRESHOLD,
            ],
            'queued_at' => $recordCount > self::LARGE_EXPORT_THRESHOLD ? now() : null,
        ]);
    }

    public function storeExport(ExportLog $exportLog): ExportLog
    {
        $exportLog->update([
            'status' => OperationalLogStatus::Processing,
            'started_at' => now(),
        ]);

        $path = $this->buildStoragePath($exportLog);

        if ($exportLog->file_format === 'pdf') {
            $pdf = Pdf::loadView('admin.books.exports.pdf', [
                'rows' => $this->buildPdfRows($exportLog->filters ?? [], $exportLog->selected_columns ?? []),
                'columns' => $this->columnLabels($exportLog->selected_columns ?? []),
                'generatedAt' => now(),
            ]);

            Storage::disk('local')->put($path, $pdf->output());
        } else {
            $writerType = $exportLog->file_format === 'csv'
                ? \Maatwebsite\Excel\Excel::CSV
                : \Maatwebsite\Excel\Excel::XLSX;

            Excel::store(
                new BooksExport($exportLog->filters ?? [], $exportLog->selected_columns ?? []),
                $path,
                'local',
                $writerType
            );
        }

        $exportLog->update([
            'status' => OperationalLogStatus::Completed,
            'output_path' => $path,
            'finished_at' => now(),
        ]);

        $exportLog = $exportLog->fresh();
        $this->notificationService->notifyExportCompleted($exportLog);
        $this->auditTrailService->recordSystemEvent('book_export_completed', $exportLog, [
            'record_count' => $exportLog->record_count,
            'format' => $exportLog->file_format,
        ], ['system', 'exports'], $exportLog->id);

        return $exportLog;
    }

    public function downloadResponse(ExportLog $exportLog): BinaryFileResponse
    {
        $path = $exportLog->output_path;
        abort_unless($path && Storage::disk($exportLog->storage_disk)->exists($path), 404);

        $exportLog->update([
            'downloaded_at' => now(),
        ]);

        return response()->download(
            Storage::disk($exportLog->storage_disk)->path($path),
            basename($path)
        );
    }

    public function templateExport(string $format): BinaryFileResponse
    {
        $fileName = 'book-import-template.'.$format;
        $rowsExport = new RowsExport([
            array_keys(self::importTemplateColumns()),
        ]);

        if ($format === 'csv') {
            return Excel::download($rowsExport, $fileName, \Maatwebsite\Excel\Excel::CSV);
        }

        return Excel::download($rowsExport, $fileName, \Maatwebsite\Excel\Excel::XLSX);
    }

    public function failureReportResponse(string $filePath): BinaryFileResponse
    {
        $disk = Storage::disk('public')->exists($filePath) ? 'public' : 'local';
        abort_unless(Storage::disk($disk)->exists($filePath), 404);

        return response()->download(
            Storage::disk($disk)->path($filePath),
            basename($filePath)
        );
    }

    public function markAsFailed(ExportLog $exportLog, string $message): void
    {
        $metadata = $exportLog->metadata ?? [];
        $metadata['error'] = $message;

        $exportLog->update([
            'status' => OperationalLogStatus::Failed,
            'finished_at' => now(),
            'metadata' => $metadata,
        ]);

        $this->notificationService->notifyExportFailed($exportLog->fresh(), $message);
        $this->auditTrailService->recordSystemEvent('book_export_failed', $exportLog, [
            'record_count' => $exportLog->record_count,
            'error' => $message,
        ], ['system', 'exports'], $exportLog->id);
    }

    public static function importTemplateColumns(): array
    {
        return [
            'isbn' => '',
            'title' => '',
            'author' => '',
            'price' => '',
            'stock_quantity' => '',
            'category' => '',
            'description' => '',
            'publication_year' => '',
        ];
    }

    public function columnLabels(array $columns): array
    {
        $columns = $this->normalizeColumns($columns);

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => self::AVAILABLE_COLUMNS[$column]])
            ->all();
    }

    public function mapBook(Book $book, array $columns): array
    {
        $columnMap = [
            'id' => $book->id,
            'title' => $book->title,
            'author' => $book->author,
            'isbn' => $book->isbn,
            'price' => number_format((float) $book->price, 2, '.', ''),
            'stock_quantity' => $book->stock_quantity,
            'description' => $book->description,
            'publication_year' => $book->publication_year,
            'category' => $book->category?->name,
        ];

        return collect($columns)
            ->mapWithKeys(fn (string $column) => [$column => $columnMap[$column] ?? null])
            ->all();
    }

    private function buildStoragePath(ExportLog $exportLog): string
    {
        return sprintf(
            'exports/books/%d/books-export-%d.%s',
            $exportLog->user_id,
            $exportLog->id,
            $exportLog->file_format
        );
    }

    private function buildPdfRows(array $filters, array $columns): Collection
    {
        $columns = $this->normalizeColumns($columns);

        return $this->buildFilteredQuery($filters)
            ->get()
            ->map(fn (Book $book) => $this->mapBook($book, $columns));
    }
}
