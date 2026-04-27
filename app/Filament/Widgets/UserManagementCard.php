<?php

namespace App\Filament\Widgets;

use App\Models\User;
use Filament\Widgets\Widget;

class UserManagementCard extends Widget
{
    protected string $view = 'filament.widgets.user-management-card';

    public function getViewData(): array
    {
        return [
            'count' => User::count(),
        ];
    }
}
