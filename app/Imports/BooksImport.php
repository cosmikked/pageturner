<?php

namespace App\Imports;

use App\Models\Book;
use App\Models\Category;
use App\Models\ImportLog;
use App\Rules\ValidIsbn;
use App\Services\BookImportService;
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

class BooksImport implements 
    ToCollection, 
    WithHeadingRow, 
    WithValidation, 
    SkipsOnFailure,
    WithBatchInserts,
    WithChunkReading
{

    use Importable, SkipsFailures;

    private const CHUNK_SIZE = 1000;

    public function __construct(
        private readonly int $importLogId,
        private readonly string $duplicateAction = 'skip'
    ) {
    }

    public function collection(Collection $rows)
    {
        $this->processChunk($rows);
    }

    private function processChunk(Collection $chunk) : void 
    {
        $importLog = ImportLog::findOrFail($this->importLogId);
        $successfulCount = 0;

        foreach ($chunk as $row) {
            $categoryId = $this->getCategoryId($row['category']);

            if ($categoryId === 0) {
                continue;
            }

            $isbn = (string) $row['isbn'];
            $existingBook = Book::where('isbn', $isbn)->first();

            if ($existingBook) {
                if ($this->duplicateAction === 'update') {
                    $existingBook->update([
                        'category_id' => $categoryId,
                        'title' => $row['title'],
                        'isbn' => $isbn,
                        'price' => $row['price'],
                        'stock_quantity' => $row['stock_quantity'],
                        'description' => $row['description'],
                        'author' => $row['author'],
                        'publication_year' => $row['publication_year']
                    ]);
                    $successfulCount++;
                }
            } else {
                Book::create([
                    'category_id' => $categoryId,
                    'title' => $row['title'],
                    'isbn' => $isbn,
                    'price' => $row['price'],
                    'stock_quantity' => $row['stock_quantity'],
                    'description' => $row['description'],
                    'author' => $row['author'],
                    'publication_year' => $row['publication_year']
                ]);
                $successfulCount++;
            }
        }

        app(BookImportService::class)->incrementProgress($importLog, $chunk->count(), $successfulCount);
    }

    public function rules(): array {
        return [
            'isbn' => ['required', new ValidIsbn()],
            'title' => 'required|string|max:255',
            'author' => 'required|string|max:255',
            'price' => 'required|numeric|min:0.01|max:9999.99',
            'stock_quantity' => 'required|integer|min:0',
            'category' => 'required|exists:categories,name',
            'description' => 'required|string',
            'publication_year' => 'required|integer|min:1000|max:9999'
        ]; 
    }

    public function batchSize(): int
    {
        return 1000;
    }

    public function chunkSize(): int
    {
        return self::CHUNK_SIZE;
    }

    public function onFailure(Failure ...$failures)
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

        app(BookImportService::class)->appendFailures(
            ImportLog::findOrFail($this->importLogId),
            $serializedFailures
        );
    }

    private function getCategoryId(string $category): int
    {
        $category = Category::where('name', ucwords($category))->first();

        return $category?->id ?? 0;
    }
}
