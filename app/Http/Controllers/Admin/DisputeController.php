<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DisputeController extends Controller
{
    public function index(): View
    {
        $disputes = Dispute::with([
            'subOrder.store',
            'subOrder.parentOrder',
            'subOrder.items',
            'buyer',
            'resolvedBy',
        ])->latest()->paginate(12);

        return view('admin.disputes.index', compact('disputes'));
    }

    public function show(Dispute $dispute): View
    {
        $dispute->load([
            'subOrder.store.owner',
            'subOrder.parentOrder',
            'subOrder.items.product',
            'subOrder.warehouseStaff',
            'buyer',
            'resolvedBy',
        ]);

        if ($dispute->status === 'open') {
            $dispute->update(['status' => 'under_review']);
        }

        return view('admin.disputes.show', compact('dispute'));
    }

    public function resolve(Request $request, Dispute $dispute): RedirectResponse
    {
        if ($dispute->status === 'resolved') {
            return back()->with('error', 'Komplain ini sudah diselesaikan.');
        }

        $validated = $request->validate([
            'resolution_type' => ['required', 'in:full_refund,partial_refund,replacement,rejected'],
            'refund_amount' => ['nullable', 'numeric', 'min:0'],
            'admin_notes' => ['required', 'string', 'min:5', 'max:2000'],
        ]);

        $subOrder = $dispute->subOrder;
        $maxOrderAmount = (float) $subOrder->subtotal_product + (float) $subOrder->shipping_cost + (float) $subOrder->wooden_crate_cost;

        $refundAmount = match ($validated['resolution_type']) {
            'full_refund' => $maxOrderAmount,
            'partial_refund' => min($maxOrderAmount, (float) ($validated['refund_amount'] ?? 0)),
            default => 0,
        };

        DB::transaction(function () use ($dispute, $subOrder, $request, $validated, $refundAmount) {
            $dispute->update([
                'resolution_type' => $validated['resolution_type'],
                'refund_amount' => $refundAmount,
                'status' => 'resolved',
                'resolved_by' => $request->user()->id,
                'admin_notes' => $validated['admin_notes'],
            ]);

            if ($validated['resolution_type'] === 'rejected') {
                $subOrder->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'payout_status' => 'ready_to_payout',
                ]);
            } elseif ($validated['resolution_type'] === 'full_refund') {
                $subOrder->update([
                    'status' => 'cancelled',
                    'payout_status' => 'refunded',
                ]);
            } elseif ($validated['resolution_type'] === 'partial_refund') {
                $adjustedNet = max(0, (float) $subOrder->net_seller_amount - $refundAmount);
                $subOrder->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                    'net_seller_amount' => $adjustedNet,
                    'payout_status' => 'ready_to_payout',
                ]);
            } elseif ($validated['resolution_type'] === 'replacement') {
                $subOrder->update([
                    'status' => 'in_production',
                    'tracking_number' => null,
                    'warehouse_qc_photo_url' => null,
                    'shipped_at' => null,
                    'payout_status' => 'held',
                ]);
            }
        });

        return redirect()->route('admin.disputes.show', $dispute)
            ->with('success', 'Keputusan moderasi komplain berhasil disimpan.');
    }
}
