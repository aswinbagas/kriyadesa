<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Review;
use App\Models\Store;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['store', 'category', 'images', 'wholesaleTiers'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'active'));

        if ($search = trim((string) $request->query('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('finishing_type', 'like', "%{$search}%")
                    ->orWhereHas('store', fn ($sq) => $sq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($categorySlug = $request->query('category')) {
            $query->whereHas('category', fn ($q) => $q->where('slug', $categorySlug));
        }

        if ($availability = $request->query('availability')) {
            if (in_array($availability, ['ready_stock', 'pre_order'], true)) {
                $query->where('availability_type', $availability);
            }
        }

        if ($storeSlug = $request->query('store')) {
            $query->whereHas('store', fn ($q) => $q->where('slug', $storeSlug));
        }

        match ($request->query('sort', 'latest')) {
            'price_asc' => $query->orderBy('price', 'asc'),
            'price_desc' => $query->orderBy('price', 'desc'),
            default => $query->latest(),
        };

        $products = $query->paginate(12)->withQueryString();

        // Used by the homepage carousel. Product images are dynamic so seller-uploaded
        // photos automatically become part of the visual banner.
        $featuredProducts = Product::query()
            ->with(['store', 'images'])
            ->where('is_active', true)
            ->whereHas('store', fn ($q) => $q->where('status', 'active'))
            ->latest()
            ->take(1)
            ->get();

        return view('buyer.home', compact(
            'products',
            'featuredProducts'
        ));
    }

    public function storeProfile(string $slug): View
    {
        $store = Store::where('slug', $slug)
            ->where('status', 'active')
            ->with('owner')
            ->firstOrFail();

        $products = Product::query()
            ->where('store_id', $store->id)
            ->where('is_active', true)
            ->with(['category', 'images', 'wholesaleTiers'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->latest()
            ->paginate(12);

        $reviews = Review::with(['buyer', 'product'])
            ->where('store_id', $store->id)
            ->latest()
            ->take(10)
            ->get();

        $avgRating = Review::where('store_id', $store->id)->avg('rating');
        $reviewCount = Review::where('store_id', $store->id)->count();

        return view('buyer.store-profile', compact(
            'store',
            'products',
            'reviews',
            'avgRating',
            'reviewCount'
        ));
    }
}
