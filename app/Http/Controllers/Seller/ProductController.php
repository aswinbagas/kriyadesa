<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductWholesaleTier;
use App\Models\Store;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');

        $products = Product::where('store_id', $store->id)
            ->with(['category', 'images', 'wholesaleTiers'])
            ->latest()
            ->paginate(12);

        return view('seller.products.index', compact('store', 'products'));
    }

    public function create(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        $categories = Category::orderBy('name')->get();

        return view('seller.products.form', [
            'store' => $store,
            'categories' => $categories,
            'product' => new Product([
                'availability_type' => 'ready_stock',
                'requires_wooden_crate' => true,
                'max_items_per_crate' => 1,
                'wooden_crate_fee' => 25000,
                'is_active' => true,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');

        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $store, $validated) {
            $slug = Str::slug($validated['name']) . '-' . strtolower(Str::random(5));

            $product = Product::create([
                'store_id' => $store->id,
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'],
                'price' => $validated['price'],
                'stock' => $validated['availability_type'] === 'ready_stock' ? (int) $validated['stock'] : 0,
                'availability_type' => $validated['availability_type'],
                'preorder_days' => $validated['availability_type'] === 'pre_order' ? (int) $validated['preorder_days'] : null,
                'finishing_type' => $validated['finishing_type'] ?? null,
                'weight_gram' => $validated['weight_gram'],
                'length_cm' => $validated['length_cm'],
                'width_cm' => $validated['width_cm'],
                'height_cm' => $validated['height_cm'],
                'requires_wooden_crate' => $request->boolean('requires_wooden_crate'),
                'max_items_per_crate' => max(1, (int) $validated['max_items_per_crate']),
                'wooden_crate_fee' => $validated['wooden_crate_fee'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            $this->syncImages($request, $product);
            $this->syncWholesaleTiers($request, $product);
        });

        return redirect()->route('seller.products.index')
            ->with('success', 'Produk gerabah baru berhasil ditambahkan.');
    }

    public function edit(Request $request, Product $product): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        abort_if($product->store_id !== $store->id, 403);

        $product->load(['images', 'wholesaleTiers']);
        $categories = Category::orderBy('name')->get();

        return view('seller.products.form', compact('store', 'categories', 'product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        abort_if($product->store_id !== $store->id, 403);

        $validated = $this->validateProduct($request);

        DB::transaction(function () use ($request, $product, $validated) {
            $product->update([
                'category_id' => $validated['category_id'],
                'name' => $validated['name'],
                'description' => $validated['description'],
                'price' => $validated['price'],
                'stock' => $validated['availability_type'] === 'ready_stock' ? (int) $validated['stock'] : 0,
                'availability_type' => $validated['availability_type'],
                'preorder_days' => $validated['availability_type'] === 'pre_order' ? (int) $validated['preorder_days'] : null,
                'finishing_type' => $validated['finishing_type'] ?? null,
                'weight_gram' => $validated['weight_gram'],
                'length_cm' => $validated['length_cm'],
                'width_cm' => $validated['width_cm'],
                'height_cm' => $validated['height_cm'],
                'requires_wooden_crate' => $request->boolean('requires_wooden_crate'),
                'max_items_per_crate' => max(1, (int) $validated['max_items_per_crate']),
                'wooden_crate_fee' => $validated['wooden_crate_fee'],
                'is_active' => $request->boolean('is_active'),
            ]);

            $this->syncImages($request, $product);
            $this->syncWholesaleTiers($request, $product);
        });

        return redirect()->route('seller.products.index')
            ->with('success', 'Data produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        abort_if($product->store_id !== $store->id, 403);

        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);

            return back()->with('info', 'Produk memiliki riwayat transaksi sehingga dinonaktifkan dari etalase.');
        }

        $product->delete();

        return back()->with('success', 'Produk berhasil dihapus.');
    }

    private function validateProduct(Request $request): array
    {
        return $request->validate([
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:160'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:1000'],
            'availability_type' => ['required', 'in:ready_stock,pre_order'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'preorder_days' => ['nullable', 'required_if:availability_type,pre_order', 'integer', 'min:1', 'max:90'],
            'finishing_type' => ['nullable', 'string', 'max:60'],
            'weight_gram' => ['required', 'integer', 'min:50'],
            'length_cm' => ['required', 'integer', 'min:1'],
            'width_cm' => ['required', 'integer', 'min:1'],
            'height_cm' => ['required', 'integer', 'min:1'],
            'max_items_per_crate' => ['required', 'integer', 'min:1', 'max:500'],
            'wooden_crate_fee' => ['required', 'numeric', 'min:0'],
            'images.*' => ['nullable', 'image', 'max:4096'],
            'tiers' => ['nullable', 'array'],
            'tiers.*.min_qty' => ['nullable', 'integer', 'min:2'],
            'tiers.*.max_qty' => ['nullable', 'integer', 'min:2'],
            'tiers.*.unit_price' => ['nullable', 'numeric', 'min:500'],
        ]);
    }

    private function syncImages(Request $request, Product $product): void
    {
        if (! $request->hasFile('images')) {
            return;
        }

        $hasPrimary = $product->images()->where('is_primary', true)->exists();
        $sortOrder = (int) $product->images()->max('sort_order');

        foreach ($request->file('images') as $index => $file) {
            $path = $file->store('products', 'public');
            $isPrimary = ! $hasPrimary && $index === 0;
            if ($isPrimary) {
                $hasPrimary = true;
            }

            ProductImage::create([
                'product_id' => $product->id,
                'image_url' => 'storage/' . $path,
                'is_primary' => $isPrimary,
                'sort_order' => ++$sortOrder,
            ]);
        }
    }

    private function syncWholesaleTiers(Request $request, Product $product): void
    {
        $product->wholesaleTiers()->delete();

        $tiers = $request->input('tiers', []);
        foreach ($tiers as $tier) {
            $minQty = isset($tier['min_qty']) ? (int) $tier['min_qty'] : 0;
            $unitPrice = isset($tier['unit_price']) ? (float) $tier['unit_price'] : 0;
            $maxQty = ! empty($tier['max_qty']) ? (int) $tier['max_qty'] : null;

            if ($minQty >= 2 && $unitPrice > 0) {
                ProductWholesaleTier::create([
                    'product_id' => $product->id,
                    'min_qty' => $minQty,
                    'max_qty' => $maxQty && $maxQty >= $minQty ? $maxQty : null,
                    'unit_price' => $unitPrice,
                ]);
            }
        }
    }
}
