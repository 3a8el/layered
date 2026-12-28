<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\Product;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextInputColumn::make('stock')
                    ->label('Available')
                    ->type('number')
                    ->placeholder('No limit')
                    ->rules(['nullable', 'integer', 'min:0'])
                    ->tooltip('Goes down with every order. At 0 it turns sold out. Empty = no limit.')
                    // An emptied box means "not counted", which isn't 0.
                    ->updateStateUsing(function (Product $record, mixed $state): ?int {
                        $record->update(['stock' => filled($state) ? (int) $state : null]);

                        return $record->stock;
                    }),
                TextColumn::make('slug')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('price')
                    ->money('EGP')
                    ->sortable(),
                TextColumn::make('days_in_advance')
                    ->label('Days in advance')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('servings')
                    ->toggleable(isToggledHiddenByDefault: true),
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
                ToggleColumn::make('is_out_of_stock')
                    ->label('Out of stock')
                    ->disabled(fn (Product $record): bool => $record->stock === 0),
                ToggleColumn::make('is_few_left')
                    ->label('Few left'),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
