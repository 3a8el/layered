<?php

namespace Tests\Feature;

use App\Mail\NewOrderAlertMail;
use App\Mail\OrderCancelledMail;
use App\Mail\OrderConfirmationMail;
use App\Models\Order;
use App\Models\Product;
use App\Support\Arabic;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/* The Arabic website: product text, and emails in the customer's language. */
class ArabicTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        Product::create([
            'slug' => 'halawa', 'size' => 'full', 'name' => 'Layered Halawa', 'name_ar' => 'لييرد حلاوة', 'price' => 880,
            'image' => 'products/x.webp', 'description' => 'x', 'description_ar' => 'وصف', 'servings' => '1',
            'days_in_advance' => 1, 'last_order_time' => '9:00 PM', 'is_active' => true,
        ]);
    }

    private function order(array $extra = []): Order
    {
        $this->postJson('/api/orders', [
            'items' => [['slug' => 'halawa', 'quantity' => 2]],
            'first_name' => 'نور', 'last_name' => 'حسن', 'email' => 'nour@example.com',
            'neighborhood' => 'Smouha', 'full_address' => '12 Example St', 'floor_apartment' => '3', 'phone' => '01012345678',
            'delivery_date' => now()->addDays(3)->toDateString(), 'delivery_time_slot' => '3-5 PM',
            'payment_method' => 'instapay', ...$extra,
        ])->assertCreated();

        return Order::latest('id')->first();
    }

    public function test_products_come_with_their_arabic(): void
    {
        $this->getJson('/api/products')->assertOk()
            ->assertJsonFragment(['name' => 'Layered Halawa', 'nameAr' => 'لييرد حلاوة', 'descriptionAr' => 'وصف']);
    }

    public function test_an_arabic_order_gets_arabic_emails_and_the_shop_stays_in_english(): void
    {
        $order = $this->order(['locale' => 'ar']);
        $order->update(['status' => 'cancelled']);

        Mail::assertSent(OrderConfirmationMail::class, fn ($mail) => $mail->locale === 'ar');
        Mail::assertSent(OrderCancelledMail::class, fn ($mail) => $mail->locale === 'ar');
        Mail::assertSent(NewOrderAlertMail::class, fn ($mail) => $mail->locale === null);
        $this->assertSame('Layered Halawa', $order->items()->first()->product_name);

        $order = $order->fresh(['items.product', 'user']);
        foreach ([OrderConfirmationMail::class, OrderCancelledMail::class] as $mail) {
            $html = (new $mail($order))->locale('ar')->render();
            foreach (['dir="rtl"', 'لييرد حلاوة', "1,760\u{a0}جنيه", 'title-ar-'] as $text) {
                $this->assertStringContainsString($text, $html);
            }
            // Nothing left in English but the brand, addresses and order number.
            $words = preg_replace('/<style.*?<\/style>|<title.*?<\/title>|<[^>]+>/s', ' ', $html);
            $words = str_replace(['12 Example St', $order->order_number, 'Floor'], '', html_entity_decode($words));
            $this->assertDoesNotMatchRegularExpression('/[A-Za-z]{3,}/', $words);
        }
    }

    public function test_an_english_order_gets_english_emails(): void
    {
        $order = $this->order()->load(['items.product', 'user']);

        $this->assertSame('en', $order->locale);
        $html = (new OrderConfirmationMail($order))->render();
        $this->assertStringContainsString('EGP 1,760', $html);
        $this->assertStringContainsString('Amount due now:', $html);
        $this->assertDoesNotMatchRegularExpression('/\p{Arabic}{3,}(?<!نور)/u', strip_tags(str_replace(['نور', 'حسن'], '', $html)));
    }

    public function test_dates_and_times_are_said_the_egyptian_way(): void
    {
        $this->assertSame('الأربع 30 ديسمبر', Arabic::date(Carbon::parse('2026-12-30')));
        $this->assertSame('3 - 5 العصر', Arabic::timeSlot('3-5 PM'));
        $this->assertSame('1 - 3 الضهر', Arabic::timeSlot('1-3 PM'));
        $this->assertSame('5 - 7 المغرب', Arabic::timeSlot('5-7 PM'));
        $this->assertSame('10 الصبح - 12 الضهر', Arabic::timeSlot('10-12 AM'));
        $this->assertSame('10 الصبح - 12 الضهر', Arabic::timeSlot('10 AM-12 PM'));
        $this->assertSame('after sunset', Arabic::timeSlot('after sunset'));
    }

    public function test_the_migration_writes_the_arabic_names(): void
    {
        $migration = require database_path('migrations/2026_12_29_170000_add_arabic_to_products_and_orders.php');
        $migration->down();
        $migration->up();

        $product = Product::where('slug', 'halawa')->first();
        $this->assertSame('لييرد حلاوة', $product->name_ar);
        $this->assertStringContainsString('طعم عارفينه من زمان', $product->description_ar);
    }
}
