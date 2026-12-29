<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

#[Fillable(['order_id', 'product_id', 'product_name', 'unit_price', 'quantity', 'stock_taken'])]
class OrderItem extends Model
{
    protected static function booted(): void
    {
        // Covers website orders and ones added in the dashboard.
        static::created(fn (OrderItem $item) => $item->takeStock());
    }

    /** Takes this line's quantity off the product's stock, if it's counted. */
    public function takeStock(): void
    {
        DB::transaction(function (): void {
            $product = Product::lockForUpdate()->find($this->product_id);
            if ($product?->stock === null || $this->stock_taken > 0) {
                return;
            }

            // The website checks there's enough before ordering. An order
            // added in the dashboard may go over, so never drop below 0.
            $taken = min($product->stock, $this->quantity);
            $product->update(['stock' => $product->stock - $taken]);
            $this->update(['stock_taken' => $taken]);
        });
    }

    /** Puts back what this line took. */
    public function returnStock(): void
    {
        DB::transaction(function (): void {
            $product = Product::lockForUpdate()->find($this->product_id);
            if ($product?->stock !== null && $this->stock_taken > 0) {
                $product->update(['stock' => $product->stock + $this->stock_taken]);
            }
            $this->update(['stock_taken' => 0]);
        });
    }

    /** The product's name for the customer, in the language of the email. */
    public function displayName(): string
    {
        return app()->isLocale('ar') ? ($this->product?->name_ar ?: $this->product_name) : $this->product_name;
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getLineTotalAttribute(): int
    {
        return $this->unit_price * $this->quantity;
    }
}
