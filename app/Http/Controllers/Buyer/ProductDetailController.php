<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\View\View;

class ProductDetailController extends Controller
{
    public function show(string $slug): View
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'active'))
            ->with([
                'store.owner',
                'category',
                'images',
                'wholesaleTiers',
                'reviews' => fn ($q) => $q->with('buyer')->latest(),
            ])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->firstOrFail();

        $relatedProducts = Product::query()
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'active'))
            ->with(['store', 'images'])
            ->take(4)
            ->get();

        return view('buyer.product-detail', compact('product', 'relatedProducts'));
    }
}
