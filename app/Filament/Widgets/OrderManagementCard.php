<?php

namespace App\Filament\Widgets;

use App\Models\Order;
use Filament\Widgets\Widget;

class OrderManagementCard extends Widget
{
    protected string $view = 'filament.widgets.order-management-card';

    public function getViewData(): array
    {
        return [
            'count' => Order::where('status', 'pending')->count(),
        ];
    }
}
