<?php

namespace App\Filament\Resources\Books;

use App\Filament\Resources\Books\Pages\ManageBooks;
use App\Models\Book;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\ImportAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class BookResource extends Resource
{
    protected static ?string $model = Book::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Select::make('category_id')
                    ->required()
                    ->relationship('category', 'name')
                    ->columnSpan('full'),
                TextInput::make('title')
                    ->required()
                    ->maxLength(255),
                TextInput::make('isbn')
                    ->required()
                    ->maxLength(13)
                    ->label('ISBN'),
                TextInput::make('author')
                    ->required()
                    ->maxLength(255),
                TextInput::make('publication_year')
                    ->required()
                    ->numeric()
                    ->minValue(1000)
                    ->maxValue(now()->year)
                    ->label('Publication Year'),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01),
                TextInput::make('stock_quantity')
                    ->required()
                    ->integer()
                    ->minValue(0)
                    ->label('Stock Quantity'),
                Textarea::make('description')
                    ->required()
                    ->rows(4)
                    ->columnSpan('full'),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextEntry::make('title'),
                TextEntry::make('isbn')
                    ->label('ISBN'),
                TextEntry::make('author'),
                TextEntry::make('publication_year')
                    ->label('Publication Year'),
                TextEntry::make('price')
                    ->money('PHP'),
                TextEntry::make('stock_quantity')
                    ->label('Stock Quantity'),
                TextEntry::make('description'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('title')
            ->columns([
                TextColumn::make('title')
                    ->searchable(),
                TextColumn::make('category.name')
                    ->label('Category'),
                TextColumn::make('isbn')
                    ->label('ISBN')
                    ->searchable(), 
                TextColumn::make('author'),
                TextColumn::make('publication_year')
                    ->label('Publication Year')
                    ->alignCenter(),
                TextColumn::make('price')
                    ->money('PHP'),
                TextColumn::make('stock_quantity')
                    ->label('Stock Quantity')
                    ->alignCenter(),
            ])
            ->filters([
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                DeleteAction::make(),
                ForceDeleteAction::make(),
                RestoreAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ])
            ->headerActions([
                
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageBooks::route('/'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
