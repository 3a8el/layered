<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        $products = Product::where('is_active', true)->get();

        return response()->json($products->map($this->transform(...)));
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json($this->transform($product));
    }

    /**
     * Older products were seeded with a path relative to the *storefront*
     * (e.g. "assets/images/layered-creme.png") -- those already resolve
     * correctly as-is, since the frontend serves them from its own domain.
     * Anything uploaded through the dashboard's FileUpload field instead
     * stores a path relative to this API's own "public" disk (e.g.
     * "products/xyz.png"), which needs resolving into a full URL on *this*
     * host before it means anything to the frontend.
     */
    private function resolveImageUrl(?string $path): ?string
    {
        if (! $path) {
            return $path;
        }

        if (str_starts_with($path, 'assets/') || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }

    private function transform(Product $product): array
    {
        return [
            'id' => $product->slug,
            'name' => $product->name,
            'price' => $product->price,
            'image' => $this->resolveImageUrl($product->image),
            'images' => collect($product->images ?? [])->map($this->resolveImageUrl(...))->all(),
            'description' => $product->description,
            'allergens' => $product->allergens,
            'daysInAdvance' => $product->days_in_advance,
            'lastOrderTime' => $product->last_order_time,
            'servings' => $product->servings,
        ];
    }
}
