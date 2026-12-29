<?php

namespace App\Models;

use App\Mail\OrderCancelledMail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

#[Fillable([
    'order_number', 'user_id', 'address_id',
    'delivery_name', 'delivery_full_address', 'delivery_neighborhood', 'delivery_phone', 'delivery_email',
    'delivery_date', 'delivery_time_slot',
    'subtotal', 'shipping_fee', 'total',
    'payment_method', 'status', 'locale',
])]
class Order extends Model
{
    private const SHIPPING_FEE = 50;

    private const NORTH_COAST_SHIPPING_FEE = 250;

    protected function casts(): array
    {
        return [
            'delivery_date' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // A cancelled order gives its trays back; un-cancelling takes them again.
        static::updated(function (Order $order): void {
            if (! $order->wasChanged('status')) {
                return;
            }
            if ($order->status === 'cancelled') {
                $order->items()->get()->each->returnStock();
                $order->emailCancellation();
            } elseif ($order->getOriginal('status') === 'cancelled') {
                $order->items()->get()->each->takeStock();
            }
        });

        // Deleting an order that hasn't gone out does the same.
        static::deleting(function (Order $order): void {
            if ($order->status === 'preparing') {
                $order->items()->get()->each->returnStock();
            }
        });
    }

    /** "#LYR-112001", without the # in Arabic, where it jumps to the wrong side. */
    public function orderNumberForText(): string
    {
        return app()->isLocale('ar') ? ltrim($this->order_number, '#') : $this->order_number;
    }

    /** The name typed at checkout, not the one saved for that email address. */
    public function firstName(): string
    {
        return Str::before(trim((string) $this->delivery_name), ' ') ?: ($this->user?->first_name ?? 'there');
    }

    /** A failed email shouldn't stop the order from being cancelled. */
    private function emailCancellation(): void
    {
        if (blank($this->delivery_email)) {
            return;
        }

        try {
            Mail::to($this->delivery_email)->locale($this->locale ?: 'en')->send(new OrderCancelledMail($this->loadMissing('items')));
        } catch (Throwable $e) {
            report($e);
        }
    }

    /* 2+ minis = free delivery, in Alexandria, for orders of minis only.
       The storefront shows the same rule: hasFreeDelivery() in js/cart.js. */
    private const FREE_DELIVERY_MINIS = 2;

    /**
     * @param  int  $minisOnlyCount  How many minis are in the order, or 0 if it has any tray.
     */
    public static function shippingFeeFor(?string $neighborhood, int $minisOnlyCount = 0): int
    {
        if ($neighborhood !== 'North Coast' && $minisOnlyCount >= self::FREE_DELIVERY_MINIS) {
            return 0;
        }

        return $neighborhood === 'North Coast' ? self::NORTH_COAST_SHIPPING_FEE : self::SHIPPING_FEE;
    }

    /* #LYR-{year}{month}{monthly sequence, zero-padded to 3 digits}
       e.g. #LYR-17001 = year 1 (2026, the business's first year) +
       month 7 (July) + the 1st order placed that month. */
    public static function nextOrderNumber(): string
    {
        $now = now();
        $yearIndex = $now->year - 2026 + 1;

        $monthlySequence = static::whereYear('created_at', $now->year)
            ->whereMonth('created_at', $now->month)
            ->count() + 1;

        return sprintf('#LYR-%d%d%03d', $yearIndex, $now->month, $monthlySequence);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Address, $this>
     */
    public function address(): BelongsTo
    {
        return $this->belongsTo(Address::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
