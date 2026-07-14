<?php

namespace App\Filament\Resources\Orders\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('order_number')
                    ->disabled()
                    ->dehydrated(false),
                Select::make('user_id')
                    ->relationship('user', 'email')
                    ->disabled()
                    ->dehydrated(false),
                Select::make('status')
                    ->options([
                        'preparing' => 'Preparing',
                        'delivered' => 'Delivered',
                        'cancelled' => 'Cancelled',
                    ])
                    ->required(),
                DatePicker::make('delivery_date')
                    ->required(),
                TextInput::make('delivery_time_slot')
                    ->label('Delivery time slot')
                    ->required(),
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
                TextInput::make('subtotal')
                    ->numeric()
                    ->prefix('EGP')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('shipping_fee')
                    ->label('Shipping fee')
                    ->numeric()
                    ->prefix('EGP')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('total')
                    ->numeric()
                    ->prefix('EGP')
                    ->disabled()
                    ->dehydrated(false),
                TextInput::make('payment_method')
                    ->label('Payment method')
                    ->disabled()
                    ->dehydrated(false),
            ]);
    }
}
