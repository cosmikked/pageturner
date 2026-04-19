<?php

namespace App\Exports;

use App\Models\Book;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithHeadings;

class BooksExport implements 
    FromQuery,
    WithHeadings,
    WithMapping
{
    private array $filters = [];

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = Book::with('category');
        // dd($this->filters);
        // Category filter
        if (!empty($this->filters['categories'])) {
            $query->whereIn('category_id', $this->filters['categories']);
        }

        // Price range filter
        if (!empty($this->filters['price_min'])) {
            $query->where('price', '>=', $this->filters['price_min']);
        }
        if (!empty($this->filters['price_max'])) {
            $query->where('price', '<=', $this->filters['price_max']);
        }

        // Stock status filter
        if (!empty($this->filters['stock_status'])) {
            match($this->filters['stock_status']) {
                'in_stock' => $query->where('stock_quantity', '>', 0),
                'low_stock' => $query->whereBetween('stock_quantity', [1, 10]),
                'out_of_stock' => $query->where('stock_quantity', 0),
            };
        }

        // Date range filter
        if (!empty($this->filters['date_from'])) {
            $query->where('publication_year', '>=', substr($this->filters['date_from'], 0, 4));
        }

        if (!empty($this->filters['date_to'])) {
            $query->where('publication_year', '<=', substr($this->filters['date_to'], 0, 4));
        }

        return $query;
    }

    public function headings(): array
    {
        return ['ID', 'Title', 'Author', 'ISBN', 'Price', 'Stock', 'Description', 'Publication Year', 'Category'];
    }
    
    public function map($row): array
    {
        return [
            $row->id,
            $row->title,
            $row->author,
            $row->isbn,
            $row->price,
            $row->stock_quantity,
            $row->description,
            $row->publication_year,
            $row->category->name
        ];
    }
}
