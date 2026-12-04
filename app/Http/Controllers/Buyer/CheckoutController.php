<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\UserAddress;
use App\Services\CheckoutSplitService;
use App\Services\ShippingCalcService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        protected CheckoutSplitService $checkoutService,
        protected ShippingCalcService $shippingCalc,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $addresses = UserAddress::where('user_id', $user->id)
            ->orderByDesc('is_default')
            ->latest()
            ->get();

        $cities = $this->shippingCalc->getCities();

        if ($user->cartItems()->count() === 0) {
            return redirect()->route('cart.index')->with('error', 'Keranjang belanja Anda masih kosong.');
        }

        $defaultAddress = $addresses->first();
        $preview = $defaultAddress
            ? $this->checkoutService->buildPreview($user, $defaultAddress)
            : null;

        return view('buyer.checkout', compact('addresses', 'defaultAddress', 'cities', 'preview'));
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'recipient_name' => ['required', 'string', 'max:120'],
            'phone' => ['required', 'string', 'max:20'],
            'city_id' => ['required', 'integer'],
            'full_address' => ['required', 'string', 'max:500'],
            'postal_code' => ['required', 'string', 'max:10'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $city = $this->shippingCalc->findCity((int) $validated['city_id']);
        if (! $city) {
            return back()->withErrors(['city_id' => 'Kota tujuan tidak valid.']);
        }

        if ($request->boolean('is_default') || $request->user()->addresses()->count() === 0) {
            $request->user()->addresses()->update(['is_default' => false]);
            $isDefault = true;
        } else {
            $isDefault = false;
        }

        UserAddress::create([
            'user_id' => $request->user()->id,
            'recipient_name' => $validated['recipient_name'],
            'phone' => $validated['phone'],
            'city_id' => $city['id'],
            'city_name' => $city['name'],
            'full_address' => $validated['full_address'],
            'postal_code' => $validated['postal_code'],
            'is_default' => $isDefault,
        ]);

        return redirect()->route('checkout.index')->with('success', 'Alamat pengiriman baru berhasil disimpan.');
    }

    public function preview(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
            'couriers' => ['nullable', 'array'],
        ]);

        $address = UserAddress::where('user_id', $request->user()->id)
            ->findOrFail($validated['address_id']);

        $preview = $this->checkoutService->buildPreview(
            $request->user(),
            $address,
            $validated['couriers'] ?? []
        );

        $storesData = collect($preview['store_groups'])->map(function ($group, $storeId) {
            return [
                'store_id' => $storeId,
                'store_name' => $group['store']->name,
                'subtotal_product' => $group['subtotal_product'],
                'wooden_crate_cost' => $group['wooden_crate_cost'],
                'billed_weight_kg' => $group['billed_weight_kg'],
                'total_chargeable_gram' => $group['total_chargeable_gram'],
                'shipping_options' => $group['shipping_options'],
                'selected_shipping' => $group['selected_shipping'],
            ];
        })->values();

        return response()->json([
            'stores' => $storesData,
            'total_product_amount' => $preview['total_product_amount'],
            'total_shipping_amount' => $preview['total_shipping_amount'],
            'total_packing_amount' => $preview['total_packing_amount'],
            'grand_total' => $preview['grand_total'],
        ]);
    }

    public function process(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'address_id' => ['required', 'integer'],
            'couriers' => ['nullable', 'array'],
        ]);

        $address = UserAddress::where('user_id', $request->user()->id)
            ->findOrFail($validated['address_id']);

        $parentOrder = $this->checkoutService->checkout(
            $request->user(),
            $address,
            $validated['couriers'] ?? []
        );

        return redirect()->route('payment.show', $parentOrder->invoice_number)
            ->with('success', 'Pesanan berhasil dibuat! Silakan pindai QRIS untuk menyelesaikan pembayaran.');
    }
}
