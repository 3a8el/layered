<?php

namespace Tests\Feature;

use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/* 2+ minis = free delivery. Minis only, and not to North Coast. */
class FreeMiniDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        foreach (['halawa' => ['full', 880], 'mini-halawa' => ['mini', 200], 'mini-creme' => ['mini', 200]] as $slug => [$size, $price]) {
            Product::create([
                'slug' => $slug, 'size' => $size, 'name' => $slug, 'price' => $price,
                'image' => 'products/x.webp', 'description' => 'x', 'allergens' => 'x', 'servings' => '1 serving',
                'days_in_advance' => 1, 'last_order_time' => '9:00 PM', 'is_active' => true,
            ]);
        }
    }

    private function order(array $items, string $neighborhood = 'Smouha'): Order
    {
        $this->postJson('/api/orders', [
            'items' => collect($items)->map(fn ($qty, $slug) => ['slug' => $slug, 'quantity' => $qty])->values()->all(),
            'first_name' => 'Nour', 'last_name' => 'Hassan', 'email' => 'nour@example.com',
            'neighborhood' => $neighborhood, 'full_address' => 'x', 'floor_apartment' => '1', 'phone' => '010',
            'delivery_date' => now()->addDays(3)->toDateString(), 'delivery_time_slot' => '1-3 PM',
            'payment_method' => 'instapay',
        ])->assertCreated();

        return Order::latest('id')->first();
    }

    public function test_one_mini_pays_delivery(): void
    {
        $this->assertSame(250, (int) $this->order(['mini-halawa' => 1])->total);
    }

    public function test_two_minis_get_free_delivery(): void
    {
        $order = $this->order(['mini-halawa' => 1, 'mini-creme' => 1]);

        $this->assertSame(0, (int) $order->shipping_fee);
        $this->assertSame(400, (int) $order->total);
        $this->assertStringContainsString('Free, on mama', (new OrderConfirmationMail($order))->render());
    }

    public function test_two_of_the_same_mini_get_free_delivery(): void
    {
        $this->assertSame(0, (int) $this->order(['mini-halawa' => 2])->shipping_fee);
    }

    public function test_trays_always_pay_delivery(): void
    {
        $this->assertSame(50, (int) $this->order(['halawa' => 2])->shipping_fee);
        $this->assertSame(50, (int) $this->order(['halawa' => 1, 'mini-halawa' => 2])->shipping_fee);
    }

    public function test_north_coast_always_pays_delivery(): void
    {
        $this->assertSame(250, (int) $this->order(['mini-halawa' => 2], 'North Coast')->shipping_fee);
    }
}
