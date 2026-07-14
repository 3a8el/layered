<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use Filament\Resources\Pages\ListRecords;

/* No "create" action — orders only ever come from the storefront's
   checkout flow (see OrderController::store), which computes totals
   from live product prices. There's no sane way to fabricate one here. */
class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;
}
