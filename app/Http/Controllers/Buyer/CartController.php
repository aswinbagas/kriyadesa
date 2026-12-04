<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Services\ShippingCalcService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        protected ShippingCalcService $shippingCalc
    ) {}

    public function index(Request $request): View
    {
        $cartItems = CartItem::with(['product.store', 'product.images', 'product.wholesaleTiers'])
            ->where('user_id', $request->user()->id)
            ->latest()
            ->get();

        $groupedStores = $cartItems
            ->filter(fn (CartItem $item) => $item->product && $item->product->store)
            ->groupBy(fn (CartItem $item) => $item->product->store_id)
            ->map(function ($items) {
                $store = $items->first()->product->store;
                $calculatedItems = $items->map(function (CartItem $item) {
                    $metrics = $this->shippingCalc->calculateItemMetrics(
                        $item->product,
                        $item->quantity,
                        $item->use_wooden_crate
                    );

                    return [
                        'cart_item' => $item,
                        'product' => $item->product,
                        'metrics' => $metrics,
                    ];
                });

                $metricsCol = $calculatedItems->pluck('metrics');

                return [
                    'store' => $store,
                    'items' => $calculatedItems,
                    'subtotal_product' => $metricsCol->sum('subtotal'),
                    'wooden_crate_cost' => $metricsCol->sum('crate_cost'),
                    'billed_weight_kg' => $this->shippingCalc->calculateSubOrderBilledWeightKg($metricsCol),
                    'total_crates' => $metricsCol->sum('crate_count'),
                ];
            });

        $grandProductTotal = $groupedStores->sum('subtotal_product');
        $grandCrateTotal = $groupedStores->sum('wooden_crate_cost');

        return view('buyer.cart', compact('groupedStores', 'grandProductTotal', 'grandCrateTotal'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'use_wooden_crate' => ['nullable', 'boolean'],
            'buyer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $product = Product::with('store')->findOrFail($validated['product_id']);

        if (! $product->is_active || $product->store->status !== 'active') {
            return back()->with('error', 'Produk ini sedang tidak aktif.');
        }

        $existing = CartItem::where('user_id', $request->user()->id)
            ->where('product_id', $product->id)
            ->first();

        $newQty = ($existing ? $existing->quantity : 0) + (int) $validated['quantity'];

        if ($product->availability_type === 'ready_stock' && $product->stock < $newQty) {
            return back()->with('error', "Stok tersedia hanya {$product->stock} unit.");
        }

        $useCrate = $product->requires_wooden_crate
            ? true
            : (bool) ($validated['use_wooden_crate'] ?? true);

        if ($existing) {
            $existing->update([
                'quantity' => $newQty,
                'use_wooden_crate' => $useCrate,
                'buyer_note' => $validated['buyer_note'] ?? $existing->buyer_note,
            ]);
        } else {
            CartItem::create([
                'user_id' => $request->user()->id,
                'product_id' => $product->id,
                'quantity' => $newQty,
                'use_wooden_crate' => $useCrate,
                'buyer_note' => $validated['buyer_note'] ?? null,
            ]);
        }

        return redirect()->route('cart.index')->with('success', "{$product->name} ditambahkan ke keranjang.");
    }

    public function update(Request $request, CartItem $cartItem): RedirectResponse
    {
        abort_if($cartItem->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'use_wooden_crate' => ['nullable', 'boolean'],
            'buyer_note' => ['nullable', 'string', 'max:500'],
        ]);

        $product = $cartItem->product;

        if ($product->availability_type === 'ready_stock' && $product->stock < (int) $validated['quantity']) {
            return back()->with('error', "Stok {$product->name} tersisa {$product->stock} unit.");
        }

        $useCrate = $product->requires_wooden_crate
            ? true
            : (bool) $request->boolean('use_wooden_crate');

        $cartItem->update([
            'quantity' => (int) $validated['quantity'],
            'use_wooden_crate' => $useCrate,
            'buyer_note' => $validated['buyer_note'] ?? null,
        ]);

        return back()->with('success', 'Keranjang diperbarui.');
    }

    public function destroy(Request $request, CartItem $cartItem): RedirectResponse
    {
        abort_if($cartItem->user_id !== $request->user()->id, 403);

        $cartItem->delete();

        return back()->with('success', 'Produk dihapus dari keranjang.');
    }
}
