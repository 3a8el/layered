<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable(['slug', 'size', 'name', 'price', 'image', 'images', 'description', 'allergens', 'days_in_advance', 'last_order_time', 'servings', 'is_active', 'is_out_of_stock', 'is_few_left'])]
class Product extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_out_of_stock' => 'boolean',
            'is_few_left' => 'boolean',
            'images' => 'array',
        ];
    }

    /**
     * Look products up by their slug (e.g. "creme") instead of numeric id,
     * matching the ids already used throughout the existing frontend.
     */
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /**
     * Products seeded before the dashboard's file uploader existed store a
     * path relative to the *storefront* (e.g. "assets/images/layered-creme.png"),
     * which resolves correctly as-is on the frontend's own domain but isn't
     * reachable from here. Anything uploaded through the dashboard instead
     * stores a path relative to this API's own "public" disk (e.g.
     * "products/xyz.png"). Used by the public API response
     * (ProductController) to turn either into a URL the frontend can
     * actually load.
     *
     * The admin form's own image preview doesn't need this -- it relies
     * instead on a symlink (storage/app/public/assets -> the frontend's
     * real assets folder) that makes legacy paths resolve correctly through
     * Filament's own disk-based preview logic directly.
     */
    public static function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return $path;
        }

        if (str_starts_with($path, 'assets/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return rtrim(config('app.frontend_url'), '/').'/'.ltrim($path, '/');
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
