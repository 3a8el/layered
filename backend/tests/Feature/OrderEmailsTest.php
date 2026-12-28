<?php

namespace Tests\Feature;

use App\Mail\NewOrderAlertMail;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/* Emails to the shop and the customer, "Keep me in the loop", and the
   dolce -> dulce product fix. */
class OrderEmailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->product('halawa', 'Layered Halawa');
    }

    private function product(string $slug, string $name): Product
    {
        return Product::create([
            'slug' => $slug, 'size' => 'full', 'name' => $name, 'price' => 880,
            'image' => 'products/x.webp', 'description' => 'x', 'allergens' => 'contains dairy, nuts and gluten',
            'servings' => '1', 'days_in_advance' => 1, 'last_order_time' => '9:00 PM', 'is_active' => true,
        ]);
    }

    private function order(array $extra = []): Order
    {
        $this->postJson('/api/orders', [
            'items' => [['slug' => 'halawa', 'quantity' => 2]],
            'first_name' => 'Nour', 'last_name' => 'Hassan', 'email' => 'nour@example.com',
            'neighborhood' => 'Smouha', 'full_address' => '12 Example St', 'floor_apartment' => '3', 'phone' => '01012345678',
            'delivery_date' => now()->addDays(3)->toDateString(), 'delivery_time_slot' => '3-5 PM',
            'payment_method' => 'instapay', ...$extra,
        ])->assertCreated();

        return Order::latest('id')->first();
    }

    public function test_the_shop_is_told_about_a_new_order(): void
    {
        $order = $this->order();

        Mail::assertSent(OrderConfirmationMail::class, 'nour@example.com');
        Mail::assertSent(NewOrderAlertMail::class, 'layeredlyrd@gmail.com');

        $html = (new NewOrderAlertMail($order))->render();
        foreach (['EGP 1,760', 'EGP 1,810', 'EGP 905', 'Nour Hassan', '01012345678', 'wa.me/201012345678', '12 Example St'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
    }

    public function test_the_alert_address_can_be_changed_or_switched_off(): void
    {
        Setting::put('order_alert_email', 'other@example.com');
        $this->order();
        Mail::assertSent(NewOrderAlertMail::class, 'other@example.com');

        Mail::fake();
        Setting::put('order_alert_email', '');
        $this->order();
        Mail::assertNotSent(NewOrderAlertMail::class);
    }

    public function test_the_customer_is_emailed_once_when_an_order_is_cancelled(): void
    {
        $order = $this->order();
        $order->update(['status' => 'delivered']);
        Mail::assertNotSent(OrderCancelledMail::class);

        $order->update(['status' => 'cancelled']);
        $order->update(['delivery_time_slot' => '1-3 PM']);
        Mail::assertSentTimes(OrderCancelledMail::class, 1);
        Mail::assertSent(OrderCancelledMail::class, 'nour@example.com');

        $html = (new OrderCancelledMail($order))->render();
        $this->assertStringContainsString('Hi Nour', $html);
        $this->assertStringContainsString('/policies#refunds', $html);
    }

    public function test_keep_me_in_the_loop_is_saved(): void
    {
        $this->order();
        $this->assertFalse((bool) User::first()->wants_updates);

        $this->order(['wants_updates' => true]);
        $this->order(['wants_updates' => false]);
        $this->assertTrue(User::first()->wants_updates);
    }

    public function test_the_dulce_migration_renames_and_corrects(): void
    {
        DB::table('products')->delete();
        $this->product('dolce', 'Layered Dulce de Leche');
        $this->product('mini-dolce', 'Mini Dulce de Leche');
        $this->product('creme', 'Layered Créme');
        $this->product('mini-halawa', 'Mini Halawa');
        $this->product('pistachio', 'Layered Pistachio')->update(['allergens' => 'custom']);

        $migration = require database_path('migrations/2026_12_28_230000_rename_dolce_to_dulce_and_fix_product_text.php');
        $migration->up();
        $migration->up();

        $products = Product::all()->keyBy('slug');
        $this->assertEqualsCanonicalizing(['dulce', 'mini-dulce', 'creme', 'mini-halawa', 'pistachio'], $products->keys()->all());
        $this->assertSame('Layered Crème', $products['creme']->name);
        $this->assertSame('contains dairy, eggs, nuts and gluten', $products['dulce']->allergens);
        $this->assertSame('contains dairy, eggs, nuts, sesame and gluten', $products['mini-halawa']->allergens);
        $this->assertSame('custom', $products['pistachio']->allergens);
    }
}
