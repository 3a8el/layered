<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/* Private, read-only list of recent website orders for the shop owner's
   Claude order tracker (a claude.ai artifact). A Claude sync task on the
   owner's account calls this and copies each new order into the tracker's
   `orders` collection.

   Auth: `Authorization: Bearer <ORDERS_FEED_TOKEN>` from .env, or `?key=`.
   If the token isn't set, the feed doesn't exist (404).
   Setup and the owner's sync instructions: docs/order-tracker-sync.md.

   Each order includes `tracker`, a record already in the tracker's own
   format, so the sync copies it as-is. The tracker owns payment, delivery
   and driver status after import, and the sync never overwrites an existing
   record. If the tracker's order fields change, update trackerRecord(). */
class OrdersFeedController extends Controller
{
    /* Website product slug → the tracker's flavor names. */
    private const FLAVORS = [
        'creme' => 'Crème',
        'halawa' => 'Halawa',
        'dolce' => 'Dulce de Leche',
        'pistachio' => 'Pistachio',
        'mini-creme' => 'Mini Crème',
        'mini-halawa' => 'Mini Halawa',
        'mini-dolce' => 'Mini Dulce de Leche',
        'mini-pistachio' => 'Mini Pistachio',
    ];

    /* What the tracker assumes for delivery. It adds 50 EGP on its own. */
    private const TRACKER_DELIVERY_FEE = 50;

    public function index(Request $request): JsonResponse
    {
        $token = (string) config('services.orders_feed.token');
        if ($token === '') {
            abort(404);
        }
        // The key may also come as ?key=…, because Claude's web fetch on
        // claude.ai can't send an Authorization header.
        $given = (string) ($request->bearerToken() ?? $request->query('key', ''));
        if (! hash_equals($token, $given)) {
            abort(401);
        }

        $data = $request->validate([
            'since' => ['nullable', 'date'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:500'],
            'key' => ['nullable', 'string'],
        ]);

        $since = isset($data['since']) ? now()->parse($data['since'])->startOfDay() : now()->subDays(14)->startOfDay();

        $orders = Order::with(['items.product', 'user'])
            ->where('created_at', '>=', $since)
            ->orderBy('id')
            ->limit($data['limit'] ?? 200)
            ->get();

        return response()->json([
            'since' => $since->toDateString(),
            'count' => $orders->count(),
            'orders' => $orders->map(fn (Order $order) => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'created_at' => $order->created_at->toIso8601String(),
                'tracker' => $this->trackerRecord($order),
            ]),
        ]);
    }

    private function trackerRecord(Order $order): array
    {
        $orderNo = ltrim($order->order_number, '#');

        $notes = [];
        if ((int) $order->shipping_fee !== self::TRACKER_DELIVERY_FEE) {
            $notes[] = "Website delivery fee was {$order->shipping_fee} EGP ({$order->delivery_neighborhood}), not 50.";
        }
        if ($order->status === 'cancelled') {
            $notes[] = 'Cancelled on the website.';
        }

        return [
            // Fixed id per website order, so syncing twice never duplicates it.
            'id' => 'web-'.$orderNo,
            'orderNo' => $orderNo,
            'channel' => 'website',
            'name' => $order->delivery_name ?: $order->user?->name ?? '',
            'phone' => $order->delivery_phone,
            'email' => $order->delivery_email ?? '',
            'address' => $order->delivery_full_address,
            'addressDetails' => '',
            'area' => $order->delivery_neighborhood ?? '',
            'mapLink' => '',
            'date' => $order->delivery_date->toDateString(),
            'slot' => $order->delivery_time_slot,
            'deliveryType' => 'driver',
            'courierFee' => 60,
            'payment' => 'awaiting',
            'delivery' => $order->status === 'cancelled' ? 'cancelled' : 'preparing',
            'gift' => false,
            'recipientName' => '',
            'recipientPhone' => '',
            'giftNote' => '',
            'items' => $order->items->map(fn (OrderItem $item) => [
                'flavor' => self::FLAVORS[$item->product?->slug] ?? $item->product_name,
                'qty' => $item->quantity,
                'price' => $item->unit_price,
            ])->values()->all(),
            'notes' => implode(' ', $notes),
            'websiteTotal' => $order->total,
            'createdAt' => $order->created_at->getTimestampMs(),
        ];
    }
}
