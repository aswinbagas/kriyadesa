<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubOrder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');

        $totalProducts = Product::where('store_id', $store->id)->count();
        $activeProducts = Product::where('store_id', $store->id)->where('is_active', true)->count();

        $waitingSellerCount = SubOrder::where('store_id', $store->id)
            ->where('status', 'paid_waiting_seller')
            ->count();

        $inProductionCount = SubOrder::where('store_id', $store->id)
            ->where('status', 'in_production')
            ->count();

        $heldFunds = SubOrder::where('store_id', $store->id)
            ->where('payout_status', 'held')
            ->whereNotIn('status', ['unpaid', 'cancelled'])
            ->sum('net_seller_amount');

        $readyToPayoutFunds = SubOrder::where('store_id', $store->id)
            ->where('payout_status', 'ready_to_payout')
            ->sum('net_seller_amount');

        $paidOutFunds = SubOrder::where('store_id', $store->id)
            ->where('payout_status', 'paid_out')
            ->sum('net_seller_amount');

        $recentOrders = SubOrder::where('store_id', $store->id)
            ->with(['parentOrder.buyer', 'items'])
            ->where('status', '!=', 'unpaid')
            ->latest()
            ->take(8)
            ->get();

        $payoutHistory = SubOrder::where('store_id', $store->id)
            ->whereIn('payout_status', ['ready_to_payout', 'paid_out'])
            ->with('paidOutBy')
            ->latest()
            ->take(10)
            ->get();

        return view('seller.dashboard', compact(
            'store',
            'totalProducts',
            'activeProducts',
            'waitingSellerCount',
            'inProductionCount',
            'heldFunds',
            'readyToPayoutFunds',
            'paidOutFunds',
            'recentOrders',
            'payoutHistory'
        ));
    }
}
