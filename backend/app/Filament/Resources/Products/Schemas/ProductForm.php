<?php

namespace App\Filament\Resources\Products\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required(),
                TextInput::make('slug')
                    ->required()
                    ->unique(ignoreRecord: true)
                    ->helperText('Used in the product URL — must be unique.'),
                TextInput::make('price')
                    ->required()
                    ->numeric()
                    ->minValue(0)
                    ->prefix('EGP'),
                FileUpload::make('image')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->required()
                    ->helperText('Drag and drop, or click to browse. This is the main photo shown on the menu and product page.'),
                FileUpload::make('images')
                    ->label('Gallery images')
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->maxSize(5120)
                    ->multiple()
                    ->reorderable()
                    ->appendFiles()
                    ->helperText('Extra photos shown as thumbnails on the product page, alongside the main image above. Drag to reorder.'),
                Textarea::make('description')
                    ->required()
                    ->columnSpanFull()
                    ->helperText('HTML allowed — matches the storefront\'s existing product copy (e.g. <strong>).'),
                TextInput::make('allergens'),
                TextInput::make('servings')
                    ->required(),
                TextInput::make('days_in_advance')
                    ->label('Days in advance')
                    ->required()
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(30)
                    ->default(1),
                TextInput::make('last_order_time')
                    ->label('Last order time')
                    ->required()
                    ->helperText('e.g. 6:00 PM'),
                Toggle::make('is_active')
                    ->label('Active (visible on the storefront)')
                    ->default(true),
            ]);
    }
}
