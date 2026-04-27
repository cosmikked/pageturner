<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\BookManagementCard;
use App\Filament\Widgets\CategoryManagementCard;
use App\Filament\Widgets\OrderManagementCard;
use App\Filament\Widgets\OrderStatusSummaryWidget;
use App\Filament\Widgets\StatsOverviewWidget;
use App\Filament\Widgets\UserManagementCard;
use Filament\Actions\Action;
use Filament\Pages\Dashboard as BaseBoard;

class Dashboard extends BaseBoard
{
    protected static ?string $title = 'Dashboard';

    public function getHeaderActions(): array
    {
        return [
            Action::make('view_orders')
                ->label('View Orders')
                ->url(route('home'))
                ->icon('heroicon-o-calendar'),
            
            Action::make('add_book')
                ->label('ADD BOOK')
                ->url(route('home'))
                ->icon('heroicon-o-plus')
                ->color('danger'),
        ];
    }

    public function getWidgets(): array
    {
        return [
            StatsOverviewWidget::class,
            BookManagementCard::class,
            CategoryManagementCard::class,
            OrderManagementCard::class,
            UserManagementCard::class,
            OrderStatusSummaryWidget::class,
        ];
    }
}