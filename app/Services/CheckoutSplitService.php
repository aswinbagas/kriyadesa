<?php

namespace App\Services;

use App\Models\CartItem;
use App\Models\OrderItem;
use App\Models\ParentOrder;
use App\Models\SubOrder;
use App\Models\User;
use App\Models\UserAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutSplitService
{
    public function __construct(
        protected ShippingCalcService $shippingCalc,
        protected DuitkuService $duitkuService,
    ) {}

    /**
     * Hitung ringkasan checkout dikelompokkan per lapak (store).
     */
    public function buildPreview(User $buyer, UserAddress $address, array $selectedCouriers = []): array
    {
        $cartItems = CartItem::with(['product.store', 'product.images', 'product.wholesaleTiers'])
            ->where('user_id', $buyer->id)
            ->get();

        if ($cartItems->isEmpty()) {
            throw ValidationException::withMessages([
                'cart' => 'Keranjang belanja Anda masih kosong.',
            ]);
        }

        $platformFeePercent = (float) config('services.kriyadesa.platform_fee_percent', 5.00);
        $grouped = $cartItems->groupBy(fn (CartItem $item) => $item->product->store_id);

        $storeGroups = [];
        $totalProduct = 0;
        $totalShipping = 0;
        $totalPacking = 0;

        foreach ($grouped as $storeId => $items) {
            $store = $items->first()->product->store;
            $preparedItems = [];

            foreach ($items as $cartItem) {
                $product = $cartItem->product;

                if (! $product->is_active || $store->status !== 'active') {
                    throw ValidationException::withMessages([
                        'cart' => "Produk {$product->name} saat ini tidak tersedia.",
                    ]);
                }

                if ($product->availability_type === 'ready_stock' && $product->stock < $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => "Stok {$product->name} tidak mencukupi (tersisa {$product->stock} unit).",
                    ]);
                }

                $metrics = $this->shippingCalc->calculateItemMetrics(
                    $product,
                    $cartItem->quantity,
                    $cartItem->use_wooden_crate
                );

                $preparedItems[] = [
                    'cart_item' => $cartItem,
                    'product' => $product,
                    'metrics' => $metrics,
                ];
            }

            $metricsCollection = collect($preparedItems)->pluck('metrics');
            $subtotalProduct = $metricsCollection->sum('subtotal');
            $woodenCrateCost = $metricsCollection->sum('crate_cost');
            $billedWeightKg = $this->shippingCalc->calculateSubOrderBilledWeightKg($metricsCollection);

            $shippingOptions = $this->shippingCalc->getShippingOptions((int) $address->city_id, $billedWeightKg);
            $chosenCode = $selectedCouriers[$storeId] ?? $shippingOptions[0]['code'];
            $selectedShipping = $this->shippingCalc->resolveShippingOption((int) $address->city_id, $billedWeightKg, $chosenCode);

            $platformFeeAmount = round($subtotalProduct * ($platformFeePercent / 100));
            $netSellerAmount = $subtotalProduct - $platformFeeAmount;

            $totalProduct += $subtotalProduct;
            $totalShipping += $selectedShipping['cost'];
            $totalPacking += $woodenCrateCost;

            $storeGroups[$storeId] = [
                'store' => $store,
                'items' => $preparedItems,
                'subtotal_product' => $subtotalProduct,
                'wooden_crate_cost' => $woodenCrateCost,
                'billed_weight_kg' => $billedWeightKg,
                'total_chargeable_gram' => $metricsCollection->sum('chargeable_weight_gram'),
                'shipping_options' => $shippingOptions,
                'selected_shipping' => $selectedShipping,
                'platform_fee_percent' => $platformFeePercent,
                'platform_fee_amount' => $platformFeeAmount,
                'net_seller_amount' => $netSellerAmount,
            ];
        }

        $grandTotal = $totalProduct + $totalShipping + $totalPacking;

        return [
            'store_groups' => $storeGroups,
            'total_product_amount' => $totalProduct,
            'total_shipping_amount' => $totalShipping,
            'total_packing_amount' => $totalPacking,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Buat 1 parent_order, N sub_orders, order_items, dan inquiry Direct QRIS Duitku.
     */
    public function checkout(User $buyer, UserAddress $address, array $selectedCouriers = []): ParentOrder
    {
        $preview = $this->buildPreview($buyer, $address, $selectedCouriers);

        return DB::transaction(function () use ($buyer, $address, $preview) {
            $invoiceNumber = 'INV-KD-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

            $parentOrder = ParentOrder::create([
                'invoice_number' => $invoiceNumber,
                'buyer_id' => $buyer->id,
                'shipping_address_snapshot' => [
                    'recipient_name' => $address->recipient_name,
                    'phone' => $address->phone,
                    'city_id' => $address->city_id,
                    'city_name' => $address->city_name,
                    'full_address' => $address->full_address,
                    'postal_code' => $address->postal_code,
                ],
                'total_product_amount' => $preview['total_product_amount'],
                'total_shipping_amount' => $preview['total_shipping_amount'],
                'total_packing_amount' => $preview['total_packing_amount'],
                'grand_total' => $preview['grand_total'],
                'payment_status' => 'unpaid',
            ]);

            $index = 1;
            foreach ($preview['store_groups'] as $group) {
                $subOrder = SubOrder::create([
                    'parent_order_id' => $parentOrder->id,
                    'store_id' => $group['store']->id,
                    'sub_order_number' => $invoiceNumber . '-S' . $index,
                    'subtotal_product' => $group['subtotal_product'],
                    'shipping_courier' => $group['selected_shipping']['courier'],
                    'shipping_service' => $group['selected_shipping']['service'],
                    'shipping_cost' => $group['selected_shipping']['cost'],
                    'wooden_crate_cost' => $group['wooden_crate_cost'],
                    'platform_fee_percent' => $group['platform_fee_percent'],
                    'platform_fee_amount' => $group['platform_fee_amount'],
                    'net_seller_amount' => $group['net_seller_amount'],
                    'status' => 'unpaid',
                    'payout_status' => 'held',
                ]);

                foreach ($group['items'] as $entry) {
                    $product = $entry['product'];
                    $cartItem = $entry['cart_item'];
                    $metrics = $entry['metrics'];

                    OrderItem::create([
                        'sub_order_id' => $subOrder->id,
                        'product_id' => $product->id,
                        'product_name_snapshot' => $product->name,
                        'unit_price_snapshot' => $metrics['unit_price'],
                        'quantity' => $cartItem->quantity,
                        'use_wooden_crate' => $metrics['use_wooden_crate'],
                        'crate_count_snapshot' => $metrics['crate_count'],
                        'wooden_crate_fee_snapshot' => $metrics['crate_cost'],
                        'subtotal' => $metrics['subtotal'],
                    ]);
                }

                $index++;
            }

            CartItem::where('user_id', $buyer->id)->delete();

            $parentOrder->load('buyer');
            $this->duitkuService->createQrisInquiry($parentOrder);

            return $parentOrder->fresh(['payment', 'subOrders.items']);
        });
    }
}
