<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\JsonResponse;

class KitchenController extends Controller
{
    public function show(): JsonResponse
    {
        return response()->json([
            'availableFrom' => Setting::kitchenAvailableFrom()?->toDateString(),
            'deliveryTimes' => Setting::offeredDeliveryTimes(),
            'fullTimes' => (object) Setting::fullDeliveryTimes(),
        ]);
    }
}
