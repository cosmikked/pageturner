<?php

namespace App\Filament\Widgets;

use App\Models\Book;
use Filament\Widgets\Widget;

class BookManagementCard extends Widget
{
    protected string $view = 'filament.widgets.book-management-card';

    public function getViewData(): array
    {
        return [
            'count' => Book::count(),
        ];
    }
}
