<?php

namespace App\Imports;

use App\Models\Book;
use App\Models\Category;
use App\Rules\ValidIsbn;
use Exception;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Importable;
use Maatwebsite\Excel\Concerns\SkipsFailures;
use Maatwebsite\Excel\Concerns\SkipsOnFailure;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithBatchInserts;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithValidation;
use Maatwebsite\Excel\Validators\Failure;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\BeforeSheet;

class BooksImport implements 
    ToCollection, 
    WithHeadingRow, 
    WithValidation, 
    SkipsOnFailure,
    WithBatchInserts
{

    use Importable, SkipsFailures;

    private $duplicateAction;
    private const CHUNK_SIZE = 1000; 

    public function __construct($duplicateAction = 'skip') {
        $this->duplicateAction = $duplicateAction;
    }
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function collection(Collection $rows)
    {
        $chunks = $rows->chunk(self::CHUNK_SIZE);
        foreach($chunks as $chunk) {
            $this->processChunk($chunk);
        }
    }

    private function processChunk(Collection $chunk) : void 
    {
        foreach ($chunk as $row) {
            $categoryId = $this->getCategoryId($row['category']);
            
            //skip if category does not exist
            if($categoryId == 0) continue;

            $existingBook = Book::where('isbn', $row['isbn'])->first();
            if($existingBook) {
                if($this->duplicateAction === 'skip') continue;
                else {
                    $existingBook->update([
                        'category_id' => $categoryId,
                        'title' => $row['title'],
                        'price' => $row['price'],
                        'stock_quantity' => $row['stock_quantity'],
                        'description' => $row['description'],
                        'author' => $row['author'],
                        'publication_year' => $row['publication_year']
                    ]);
                }
            } else {
                Book::create([
                    'category_id' => $categoryId,
                    'title' => $row['title'],
                    'isbn' => $row['isbn'],
                    'price' => $row['price'],
                    'stock_quantity' => $row['stock_quantity'],
                    'description' => $row['description'],
                    'author' => $row['author'],
                    'publication_year' => $row['publication_year']
                ]);
            }
        }
    }

    public function rules(): array {
        return [
            'isbn' => ['required', 'string', new ValidIsbn()],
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

    public function onFailure(Failure ...$failures) {
        foreach ($failures as $failure) {
            $this->failures[] = [
                'row' => $failure->row(),
                'attribute' => $failure->attribute(),
                'errors' => $failure->errors(),
            ];
        }
    }

    // returns 0 if category is not found 
    private function getCategoryId(string $category) {
        $category = Category::where('name', ucwords($category))->first();
        return $category?->id ?? 0;
    }

    public function getFailures() {
        return $this->failures;
    }
}
