<?php

namespace App\Exports;

use App\Models\Book;
use App\Services\BookExportService;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BooksExport implements 
    FromQuery,
    WithHeadings,
    WithMapping
{
    public function __construct(
        private readonly array $filters = [],
        private readonly array $columns = []
    ) {
    }

    public function query()
    {
        return app(BookExportService::class)->buildFilteredQuery($this->filters);
    }

    public function headings(): array
    {
        return array_values(app(BookExportService::class)->columnLabels($this->columns));
    }
    
    public function map($row): array
    {
        $columns = app(BookExportService::class)->normalizeColumns($this->columns);

        return array_values(app(BookExportService::class)->mapBook($row, $columns));
    }
}
