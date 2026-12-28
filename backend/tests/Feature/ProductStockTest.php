<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/* The number available per product, and selling out by itself at 0. */
class ProductStockTest extends TestCase
{
    use RefreshDatabase;

    private Product $halawa;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();

        $this->halawa = Product::create([
            'slug' => 'halawa', 'size' => 'full', 'name' => 'Layered Halawa', 'price' => 880,
            'image' => 'products/x.webp', 'description' => 'x', 'allergens' => 'x', 'servings' => '1 serving',
            'days_in_advance' => 1, 'last_order_time' => '9:00 PM', 'is_active' => true, 'stock' => 3,
        ]);
    }

    private function order(int ...$quantities): TestResponse
    {
        return $this->postJson('/api/orders', [
            'items' => array_map(fn (int $quantity): array => ['slug' => 'halawa', 'quantity' => $quantity], $quantities),
            'first_name' => 'Nour', 'last_name' => 'Hassan', 'email' => 'nour@example.com',
            'neighborhood' => 'Smouha', 'full_address' => 'x', 'floor_apartment' => '1', 'phone' => '010',
            'delivery_date' => now()->addDays(3)->toDateString(), 'delivery_time_slot' => '3-5 PM',
            'payment_method' => 'instapay',
        ]);
    }

    private function assertStock(?int $stock, bool $soldOut): void
    {
        $this->halawa->refresh();
        $this->assertSame($stock, $this->halawa->stock);
        $this->assertSame($soldOut, $this->halawa->is_out_of_stock);
        $this->getJson('/api/products')->assertJsonPath('0.stock', $stock)->assertJsonPath('0.outOfStock', $soldOut);
    }

    public function test_orders_count_down_and_the_last_one_sells_it_out(): void
    {
        $this->order(1)->assertCreated();
        $this->assertStock(2, false);

        $this->order(2)->assertCreated();
        $this->assertStock(0, true);
        $this->order(1)->assertUnprocessable();
    }

    public function test_nobody_can_order_more_than_are_left(): void
    {
        $this->order(4)->assertUnprocessable()
            ->assertJsonPath('errors.items.0', 'Only 3 Layered Halawa left. Please lower the quantity in your cart.');
        $this->order(2, 2)->assertUnprocessable();

        $this->assertStock(3, false);
        $this->assertSame(0, Order::count());
    }

    public function test_an_uncounted_product_has_no_limit(): void
    {
        $this->halawa->update(['stock' => null]);

        $this->order(50)->assertCreated();
        $this->assertStock(null, false);
    }

    public function test_cancelling_gives_back_and_reopens(): void
    {
        $this->order(3)->assertCreated();
        $order = Order::first();

        $order->update(['status' => 'cancelled']);
        $this->assertStock(3, false);

        $order->update(['status' => 'preparing']);
        $this->assertStock(0, true);
    }

    public function test_an_order_from_before_counting_gives_nothing_back(): void
    {
        $this->halawa->update(['stock' => null]);
        $this->order(2)->assertCreated();
        $this->halawa->refresh()->update(['stock' => 5]);

        Order::first()->update(['status' => 'cancelled']);
        $this->assertStock(5, false);
    }

    public function test_deleting_only_gives_back_an_order_not_delivered_yet(): void
    {
        $this->order(1)->assertCreated();
        $this->order(1)->assertCreated();
        Order::first()->update(['status' => 'delivered']);
        $this->assertStock(1, false);

        Order::all()->each->delete();
        $this->assertStock(2, false);
    }

    public function test_refilling_reopens_but_a_manual_sold_out_stays(): void
    {
        $this->halawa->update(['stock' => 0]);
        $this->assertStock(0, true);
        $this->halawa->update(['stock' => 10]);
        $this->assertStock(10, false);

        $this->halawa->update(['is_out_of_stock' => true]);
        $this->halawa->update(['stock' => 12]);
        $this->assertStock(12, true);
    }
}
