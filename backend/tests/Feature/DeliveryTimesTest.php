<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/* Delivery times edited, switched off or marked full from the dashboard. */
class DeliveryTimesTest extends TestCase
{
    use RefreshDatabase;

    private string $day;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->day = now()->addDays(3)->toDateString();

        Product::create([
            'slug' => 'halawa', 'size' => 'full', 'name' => 'Layered Halawa', 'price' => 880,
            'image' => 'products/x.webp', 'description' => 'x', 'allergens' => 'x', 'servings' => '1 serving',
            'days_in_advance' => 1, 'last_order_time' => '9:00 PM', 'is_active' => true,
        ]);
    }

    private function order(string $time, ?string $day = null): TestResponse
    {
        return $this->postJson('/api/orders', [
            'items' => [['slug' => 'halawa', 'quantity' => 1]],
            'first_name' => 'Nour', 'last_name' => 'Hassan', 'email' => 'nour@example.com',
            'neighborhood' => 'Smouha', 'full_address' => 'x', 'floor_apartment' => '1', 'phone' => '010',
            'delivery_date' => $day ?? $this->day, 'delivery_time_slot' => $time,
            'payment_method' => 'instapay',
        ]);
    }

    public function test_the_usual_times_are_offered_before_anything_is_edited(): void
    {
        $this->getJson('/api/kitchen')->assertOk()
            ->assertJsonPath('deliveryTimes', ['10-12 AM', '1-3 PM', '3-5 PM', '5-7 PM']);
        $this->order('3-5 PM')->assertCreated();
    }

    public function test_a_full_time_is_blocked_on_that_day_only(): void
    {
        Setting::markDeliveryTimesFull($this->day, ['3-5 PM']);

        $this->getJson('/api/kitchen')->assertJsonPath('fullTimes', [$this->day => ['3-5 PM']]);
        $this->order('3-5 PM')->assertUnprocessable()->assertJsonValidationErrors('delivery_time_slot');
        $this->order('1-3 PM')->assertCreated();
        $this->order('3-5 PM', now()->addDays(4)->toDateString())->assertCreated();

        Setting::markDeliveryTimesFull($this->day, []);
        $this->order('3-5 PM')->assertCreated();
    }

    public function test_a_time_switched_off_is_blocked_every_day(): void
    {
        Setting::saveDeliveryTimes([['label' => '1-3 PM', 'on' => false], ['label' => '3-5 PM', 'on' => true]]);

        $this->getJson('/api/kitchen')->assertJsonPath('deliveryTimes', ['3-5 PM']);
        $this->order('1-3 PM')->assertUnprocessable();
    }

    public function test_a_renamed_time_stays_full(): void
    {
        Setting::markDeliveryTimesFull($this->day, ['3-5 PM']);
        Setting::saveDeliveryTimes([
            ['label' => '1-3 PM', 'on' => true, 'original' => '1-3 PM'],
            ['label' => '4-6 PM', 'on' => true, 'original' => '3-5 PM'],
        ]);

        $this->assertSame([$this->day => ['4-6 PM']], Setting::fullDeliveryTimes());
        $this->order('4-6 PM')->assertUnprocessable();
    }
}
