<?php

namespace App\Filament\Resources\Orders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/* Order line items are a price/name snapshot taken when the order was
   placed (see OrderItem model) — intentionally not editable here, since
   changing them after the fact would desync the order from what was
   actually charged and delivered. Items are only ever set once, via the
   repeater on OrderResource's create form. */
class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('product_name')
            ->columns([
                TextColumn::make('product_name')
                    ->label('Product'),
                TextColumn::make('unit_price')
                    ->label('Unit price')
                    ->money('EGP'),
                TextColumn::make('quantity'),
                TextColumn::make('line_total')
                    ->label('Line total')
                    ->money('EGP')
                    ->state(fn ($record) => $record->unit_price * $record->quantity),
            ])
            ->filters([])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
