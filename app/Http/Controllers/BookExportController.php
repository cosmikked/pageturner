<?php

namespace App\Http\Controllers;

use App\Exports\BooksExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class BookExportController extends Controller
{
    public function export()
    {
        $filters = request()->query();
        $format = $filters['format'] ?? 'xlsx';

        $fileName = 'books.' . $format;
        return Excel::download(new BooksExport($filters), $fileName);
    }
}
