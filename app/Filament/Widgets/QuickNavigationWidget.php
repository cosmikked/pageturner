<?php

namespace App\Filament\Widgets;

use App\Models\Book;
use App\Models\Category;
use App\Models\Order;
use App\Models\User;
use Filament\Widgets\Widget;

class QuickNavigationWidget extends Widget
{
    protected string $view = 'filament.widgets.quick-navigation-widget';

    public function getViewData(): array
    {
        return [
            'books' => Book::count(),
            'categories' => Category::count(),
            'orders' => Order::where('status', 'pending')->count(),
            'users' => User::count(),
        ];
    }
}
