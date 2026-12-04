<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayoutController extends Controller
{
    public function index(Request $request): View
    {
        $statusFilter = $request->query('payout_status', 'ready_to_payout');

        $query = SubOrder::with(['store.owner', 'parentOrder.buyer', 'paidOutBy'])
            ->where('status', '!=', 'unpaid');

        if ($statusFilter && $statusFilter !== 'all') {
            $query->where('payout_status', $statusFilter);
        }

        $subOrders = $query->latest()->paginate(15)->withQueryString();

        $summary = [
            'ready_amount' => SubOrder::where('payout_status', 'ready_to_payout')->sum('net_seller_amount'),
            'held_amount' => SubOrder::where('payout_status', 'held')->whereNotIn('status', ['unpaid', 'cancelled'])->sum('net_seller_amount'),
            'paid_out_amount' => SubOrder::where('payout_status', 'paid_out')->sum('net_seller_amount'),
            'bumdes_fee_total' => SubOrder::whereIn('payout_status', ['ready_to_payout', 'paid_out'])->sum('platform_fee_amount'),
        ];

        return view('admin.payouts', compact('subOrders', 'statusFilter', 'summary'));
    }

    public function process(Request $request, SubOrder $subOrder): RedirectResponse
    {
        if ($subOrder->payout_status !== 'ready_to_payout') {
            return back()->with('error', 'Pesanan ini belum berstatus Siap Dicairkan.');
        }

        $request->validate([
            'payout_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ]);

        $path = $request->file('payout_proof')->store('payouts/proofs', 'public');

        $subOrder->update([
            'payout_status' => 'paid_out',
            'payout_proof_url' => 'storage/' . $path,
            'paid_out_at' => now(),
            'paid_out_by' => $request->user()->id,
        ]);

        return back()->with('success', "Pencairan dana sebesar Rp " . number_format((float) $subOrder->net_seller_amount, 0, ',', '.') . " untuk {$subOrder->sub_order_number} berhasil dicatat.");
    }
}
