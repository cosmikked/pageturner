<?php

namespace App\Filament\Widgets;

use App\Models\Category;
use Filament\Widgets\Widget;

class CategoryManagementCard extends Widget
{
    protected string $view = 'filament.widgets.category-management-card';

    public function getViewData(): array
    {
        return [
            'count' => Category::count(),
        ];
    }
}
