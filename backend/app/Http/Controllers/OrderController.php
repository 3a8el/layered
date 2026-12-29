<?php

namespace App\Http\Controllers;

use App\Mail\NewOrderAlertMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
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
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'neighborhood' => ['required', 'string', 'max:255'],
            'full_address' => ['required', 'string', 'max:255'],
            'floor_apartment' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'delivery_date' => ['required', 'date'],
            'delivery_time_slot' => ['required', 'string'],
            'payment_method' => ['required', 'string', 'in:instapay'],
            'wants_updates' => ['nullable', 'boolean'],
            'locale' => ['nullable', 'string', 'in:en,ar'],
        ]);

        $data['email'] = strtolower(trim($data['email']));

        $products = Product::whereIn('slug', collect($data['items'])->pluck('slug'))->get()->keyBy('slug');

        $outOfStock = $products->where('is_out_of_stock', true)->pluck('name');
        if ($outOfStock->isNotEmpty()) {
            throw ValidationException::withMessages([
                'items' => ["{$outOfStock->join(', ', ' and ')} is sold out right now. Please remove it from your cart."],
            ]);
        }

        $minDate = now()->startOfDay()->addDays((int) $products->max('days_in_advance'));
        $kitchenAvailableFrom = Setting::kitchenAvailableFrom();
        if ($kitchenAvailableFrom && $kitchenAvailableFrom->gt($minDate)) {
            $minDate = $kitchenAvailableFrom;
        }
        if (Carbon::parse($data['delivery_date'])->lt($minDate)) {
            throw ValidationException::withMessages([
                'delivery_date' => ["Earliest delivery date for this order is {$minDate->toDateString()}."],
            ]);
        }

        $deliveryDate = Carbon::parse($data['delivery_date'])->toDateString();
        $fullTimes = Setting::fullDeliveryTimes()[$deliveryDate] ?? [];
        if (! in_array($data['delivery_time_slot'], array_diff(Setting::offeredDeliveryTimes(), $fullTimes), true)) {
            throw ValidationException::withMessages([
                'delivery_time_slot' => ["{$data['delivery_time_slot']} isn't available on that day. Please pick another time."],
            ]);
        }

        $subtotal = collect($data['items'])->sum(fn ($item) => $products[$item['slug']]->price * $item['quantity']);
        $minisOnlyCount = $products->every(fn (Product $product) => $product->size === 'mini')
            ? (int) collect($data['items'])->sum('quantity')
            : 0;
        $shippingFee = Order::shippingFeeFor($data['neighborhood'], $minisOnlyCount);
        $total = $subtotal + $shippingFee;

        $order = DB::transaction(function () use ($data, $subtotal, $shippingFee, $total, $products) {
            $this->checkStock($data['items']);
            $user = $this->customerFor($data);

            $order = $user->orders()->create([
                'order_number' => Order::nextOrderNumber(),
                'delivery_name' => trim("{$data['first_name']} {$data['last_name']}"),
                'delivery_full_address' => $this->fullAddress($data),
                'delivery_neighborhood' => $data['neighborhood'],
                'delivery_phone' => $data['phone'],
                'delivery_email' => $data['email'],
                'delivery_date' => $data['delivery_date'],
                'delivery_time_slot' => $data['delivery_time_slot'],
                'subtotal' => $subtotal,
                'shipping_fee' => $shippingFee,
                'total' => $total,
                'payment_method' => $data['payment_method'],
                'status' => 'preparing',
                'locale' => $data['locale'] ?? 'en',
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

        $order->load(['items.product', 'user']);

        // A failed send shouldn't fail the order itself -- the order is
        // already placed and paid for, the email is just a nice-to-have.
        try {
            Mail::to($order->delivery_email)->locale($order->locale)->send(new OrderConfirmationMail($order));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($alertEmail = Setting::orderAlertEmail()) {
            try {
                Mail::to($alertEmail)->send(new NewOrderAlertMail($order));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json($this->transform($order), 201);
    }

    /* Inside the order's transaction with the products locked, so two people
       can't both get the last tray. OrderItem::takeStock() does the counting. */
    private function checkStock(array $items): void
    {
        $wanted = collect($items)->groupBy('slug')->map->sum('quantity');

        foreach (Product::whereIn('slug', $wanted->keys())->orderBy('id')->lockForUpdate()->get() as $product) {
            if ($product->stock !== null && $wanted[$product->slug] > $product->stock) {
                throw ValidationException::withMessages([
                    'items' => [$product->stock === 0
                        ? "{$product->name} just sold out. Please remove it from your cart."
                        : "Only {$product->stock} {$product->name} left. Please lower the quantity in your cart."],
                ]);
            }
        }
    }

    /* Customers check out without signing in (customer accounts are switched
       off on the storefront for now), so the customer record is created
       from the checkout details, keyed by email. A returning email gets the
       order added to its existing record. That record's name and phone are
       left alone (only a missing phone is filled in), so a stranger typing
       someone else's email can't overwrite their details. The order itself
       keeps its own copy of the delivery details either way. */
    private function customerFor(array $data): User
    {
        $user = User::firstOrCreate(
            ['email' => $data['email']],
            [
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                // Nobody knows this password. The account can only be signed
                // into after a "forgot password" reset, if accounts come back.
                'password' => Str::random(64),
                'badge' => "Mama's Favorite",
            ],
        );

        if (! $user->wasRecentlyCreated && blank($user->phone)) {
            $user->update(['phone' => $data['phone']]);
        }

        // Ticking the box signs them up; leaving it empty later doesn't undo it.
        if ($data['wants_updates'] ?? false) {
            $user->update(['wants_updates' => true]);
        }

        return $user;
    }

    private function fullAddress(array $data): string
    {
        return filled($data['floor_apartment'] ?? null)
            ? "{$data['full_address']}, {$data['floor_apartment']}"
            : $data['full_address'];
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
