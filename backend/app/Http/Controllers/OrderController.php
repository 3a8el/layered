<?php

namespace App\Http\Controllers;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const SHIPPING_FEE = 50;
    private const NORTH_COAST_SHIPPING_FEE = 250;

    private function shippingFeeFor(string $neighborhood): int
    {
        return $neighborhood === 'North Coast' ? self::NORTH_COAST_SHIPPING_FEE : self::SHIPPING_FEE;
    }

    public function index(Request $request): JsonResponse
    {
        $orders = $request->user()->orders()->with('items')->latest('delivery_date')->latest('id')->get();

        return response()->json($orders->map($this->transform(...)));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.slug' => ['required', 'string', 'exists:products,slug'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'email' => ['required', 'email'],
            'address_id' => ['nullable', 'integer', 'exists:addresses,id'],
            'label' => ['nullable', 'string', 'max:255'],
            'neighborhood' => ['required_without:address_id', 'string', 'max:255'],
            'full_address' => ['required_without:address_id', 'string', 'max:255'],
            'floor_apartment' => ['nullable', 'string', 'max:255'],
            'phone' => ['required_without:address_id', 'string', 'max:50'],
            'save_address' => ['boolean'],
            'delivery_date' => ['required', 'date'],
            'delivery_time_slot' => ['required', 'string'],
            'payment_method' => ['required', 'string', 'in:instapay'],
        ]);

        $user = $request->user();

        $products = Product::whereIn('slug', collect($data['items'])->pluck('slug'))->get()->keyBy('slug');

        $minDate = now()->startOfDay()->addDays((int) $products->max('days_in_advance'));
        if (Carbon::parse($data['delivery_date'])->lt($minDate)) {
            throw ValidationException::withMessages([
                'delivery_date' => ["Earliest delivery date for this order is {$minDate->toDateString()}."],
            ]);
        }

        $address = null;
        if (! empty($data['address_id'])) {
            $address = $user->addresses()->findOrFail($data['address_id']);
        } elseif ($request->boolean('save_address')) {
            $address = $user->addresses()->create([
                'label' => $data['label'] ?? null,
                'neighborhood' => $data['neighborhood'],
                'full_address' => $data['full_address'],
                'floor_apartment' => $data['floor_apartment'] ?? null,
                'phone' => $data['phone'],
                'is_default' => $user->addresses()->doesntExist(),
            ]);
        }

        $deliveryFullAddress = $address ? $address->full_address : $data['full_address'];
        $deliveryNeighborhood = $address ? $address->neighborhood : $data['neighborhood'];
        $deliveryPhone = $address ? $address->phone : $data['phone'];

        $subtotal = collect($data['items'])->sum(fn ($item) => $products[$item['slug']]->price * $item['quantity']);
        $shippingFee = $this->shippingFeeFor($deliveryNeighborhood);
        $total = $subtotal + $shippingFee;

        $order = DB::transaction(function () use ($data, $user, $address, $deliveryFullAddress, $deliveryNeighborhood, $deliveryPhone, $subtotal, $shippingFee, $total, $products) {
            $order = $user->orders()->create([
                'order_number' => $this->nextOrderNumber(),
                'address_id' => $address?->id,
                'delivery_full_address' => $deliveryFullAddress,
                'delivery_neighborhood' => $deliveryNeighborhood,
                'delivery_phone' => $deliveryPhone,
                'delivery_email' => $data['email'],
                'delivery_date' => $data['delivery_date'],
                'delivery_time_slot' => $data['delivery_time_slot'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'status' => 'preparing',
            ]);

            foreach ($data['items'] as $item) {
                $product = $products[$item['slug']];
                $order->items()->create([
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit_price' => $product->price,
                    'quantity' => $item['quantity'],
                ]);
            }

            return $order;
        });

        $order->load(['items', 'user']);

        // A failed send shouldn't fail the order itself -- the order is
        // already placed and paid for, the email is just a nice-to-have.
        try {
            Mail::to($order->delivery_email)->send(new OrderConfirmationMail($order));
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json($this->transform($order), 201);
    }

    /* #LYR-{year}{month}{monthly sequence, zero-padded to 3 digits}
       e.g. #LYR-17001 = year 1 (2026, the business's first year) +
       month 7 (July) + the 1st order placed that month. */
    private function nextOrderNumber(): string
    {
        $now = now();
        $yearIndex = $now->year - 2026 + 1;

        $monthlySequence = Order::whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count() + 1;

        return sprintf('#LYR-%d%d%03d', $yearIndex, $now->month, $monthlySequence);
    }

    private function transform(Order $order): array
    {
        return [
            'number' => $order->order_number,
            'items' => $order->items->pluck('product_name')->all(),
            'date' => $order->delivery_date->toDateString(),
            'time' => $order->delivery_time_slot,
            'total' => $order->total,
            'status' => ucfirst($order->status),
        ];
    }
}
