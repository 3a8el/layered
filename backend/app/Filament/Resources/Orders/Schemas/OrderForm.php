<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('order_number')
                    ->disabled()
                    ->dehydrated(false)
                    ->visibleOn('edit'),
                Select::make('user_id')
                    ->label('Customer')
                    ->relationship('user', 'email')
                    ->getOptionLabelFromRecordUsing(fn (User $record): string => "{$record->name} ({$record->email})")
                    ->searchable(['first_name', 'last_name', 'email'])
                    ->required()
                    ->disabled(fn (?Order $record): bool => $record !== null)
                    ->dehydrated(fn (?Order $record): bool => $record === null),
                Select::make('status')
                    ->options([
                        'preparing' => 'Preparing',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required()
                    ->helperText('Saving as Cancelled emails the customer and gives the trays back.')
                    ->visibleOn('edit'),
                DatePicker::make('delivery_date')
                    ->required(),
                TextInput::make('delivery_time_slot')
                    ->label('Delivery time slot')
                    ->datalist(fn (): array => Setting::offeredDeliveryTimes())
                    ->required(),
                TextInput::make('delivery_neighborhood')
                    ->label('Neighborhood')
                    ->required()
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Set $set, string $operation): void {
                        if ($operation === 'create') {
                            $set('shipping_fee', Order::shippingFeeFor($state));
                        }
                    }),
                TextInput::make('delivery_name')
                    ->label('Name on order'),
                TextInput::make('delivery_full_address')
                    ->label('Delivery address')
                    ->required(),
                TextInput::make('delivery_phone')
                    ->label('Delivery phone')
                    ->tel()
                    ->required(),
                TextInput::make('delivery_email')
                    ->label('Delivery email')
                    ->email(),
                Select::make('payment_method')
                    ->label('Payment method')
                    ->options([
                        'instapay' => 'InstaPay',
                    ])
                    ->default('instapay')
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                Repeater::make('items')
                    ->relationship('items')
                    ->visibleOn('create')
                    ->label('Order items')
                    ->schema([
                        Select::make('product_id')
                            ->label('Product')
                            ->options(fn (): array => Product::query()->where('is_active', true)->pluck('name', 'id')->all())
                            ->searchable()
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                $product = $state ? Product::find($state) : null;
                                $set('product_name', $product?->name);
                                $set('unit_price', $product?->price);
                            }),
                        Hidden::make('product_name'),
                        TextInput::make('unit_price')
                            ->label('Unit price')
                            ->numeric()
                            ->prefix('EGP')
                            ->required()
                            ->disabled()
                            ->dehydrated(),
                        TextInput::make('quantity')
                            ->numeric()
                            ->required()
                            ->default(1)
                            ->minValue(1),
                    ])
                    ->columns(3)
                    ->required()
                    ->minItems(1)
                    ->addActionLabel('Add product')
                    ->live()
                    ->afterStateUpdated(function (array $state, Get $get, Set $set): void {
                        $subtotal = collect($state)->sum(fn ($item) => (int) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0));
                        $set('subtotal', $subtotal);
                        $set('total', $subtotal + (int) ($get('shipping_fee') ?? 0));
                    }),
                TextInput::make('shipping_fee')
                    ->label('Shipping fee')
                    ->numeric()
                    ->prefix('EGP')
                    ->default(50)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->disabled(fn (string $operation): bool => $operation !== 'create')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create')
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (?string $state, Get $get, Set $set): void {
                        $subtotal = collect($get('items') ?? [])
                            ->sum(fn ($item) => (int) ($item['unit_price'] ?? 0) * (int) ($item['quantity'] ?? 0));
                        $set('total', $subtotal + (int) $state);
                    }),
                TextInput::make('subtotal')
                    ->numeric()
                    ->prefix('EGP')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('total')
                    ->numeric()
                    ->prefix('EGP')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
