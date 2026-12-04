<?php

namespace App\Http\Controllers\Seller;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');

        $status = $request->query('status');

        $query = SubOrder::where('store_id', $store->id)
            ->with(['parentOrder.buyer', 'items.product.images', 'dispute'])
            ->where('status', '!=', 'unpaid');

        if ($status) {
            $query->where('status', $status);
        }

        $orders = $query->latest()->paginate(12)->withQueryString();

        return view('seller.orders.index', compact('store', 'orders', 'status'));
    }

    public function acceptOrder(Request $request, SubOrder $subOrder): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        abort_if($subOrder->store_id !== $store->id, 403);

        if ($subOrder->status !== 'paid_waiting_seller') {
            return back()->with('error', 'Status pesanan tidak valid untuk diterima.');
        }

        $subOrder->update([
            'status' => 'in_production',
        ]);

        return back()->with('success', "Pesanan {$subOrder->sub_order_number} diterima. Silakan siapkan/produksi gerabah sebelum disetor ke Gudang BUMDes.");
    }

    public function deliverToWarehouse(Request $request, SubOrder $subOrder): RedirectResponse
    {
        /** @var Store $store */
        $store = $request->attributes->get('activeStore');
        abort_if($subOrder->store_id !== $store->id, 403);

        if ($subOrder->status !== 'in_production') {
            return back()->with('error', 'Pesanan harus berada pada tahap Produksi / Penyiapan sebelum disetor ke Gudang BUMDes.');
        }

        $subOrder->update([
            'status' => 'at_warehouse_packing',
        ]);

        return back()->with('success', "Pesanan {$subOrder->sub_order_number} telah ditandai disetor ke Gudang BUMDes untuk pemeriksaan QC & pembuatan peti kayu.");
    }
}
