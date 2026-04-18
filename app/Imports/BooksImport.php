<?php

namespace App\Imports;

use App\Models\Book;
use App\Models\Category;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class BooksImport implements ToCollection, WithHeadingRow
{
    /**
    * @param array $row
    *
    * @return \Illuminate\Database\Eloquent\Model|null
    */
    public function collection(Collection $rows)
    {
        foreach($rows as $row) {
            $categoryId = $this->getCategoryId($row['category']);
            
            //skip if category does not exist
            if($categoryId == 0) continue;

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

    // returns 0 if category is not found 
    private function getCategoryId(string $category) {
        $category = Category::where('name', ucwords($category))->first();
        return $category?->id ?? 0;
    }
}
