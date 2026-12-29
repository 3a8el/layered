<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\JsonResponse;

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

    private function transform(Product $product): array
    {
        return [
            'id' => $product->slug,
            'name' => $product->name,
            'nameAr' => $product->name_ar,
            'size' => $product->size ?? 'full',
            'price' => $product->price,
            'image' => Product::resolveImageUrl($product->image),
            'images' => collect($product->images ?? [])->map(Product::resolveImageUrl(...))->all(),
            'description' => $product->description,
            'descriptionAr' => $product->description_ar,
            'allergens' => $product->allergens,
            'daysInAdvance' => $product->days_in_advance,
            'lastOrderTime' => $product->last_order_time,
            'servings' => $product->servings,
            'outOfStock' => $product->is_out_of_stock,
            'fewLeft' => $product->is_few_left,
            'stock' => $product->stock, // null = not counted
        ];
    }
}
