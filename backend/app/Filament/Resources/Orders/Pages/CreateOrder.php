<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Resources\Pages\CreateRecord;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    /**
     * order_number is generated server-side (never user input); subtotal/total
     * are unsigned NOT NULL columns but can't be known until the line-item
     * repeater's relationship is saved, which Filament does after the record
     * is created -- placeholder zeros here, corrected in afterCreate().
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['order_number'] = Order::nextOrderNumber();
        $data['status'] = 'preparing';
        $data['subtotal'] = 0;
        $data['total'] = $data['shipping_fee'] ?? 0;

        return $data;
    }

    protected function afterCreate(): void
    {
        $order = $this->record;
        $order->loadMissing('items');

        $subtotal = $order->items->sum(fn ($item) => $item->unit_price * $item->quantity);

        $order->update([
            'subtotal' => $subtotal,
            'total' => $subtotal + $order->shipping_fee,
        ]);
    }
}
