<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SubOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class WarehouseQcController extends Controller
{
    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'queue');

        $queueOrders = SubOrder::where('status', 'at_warehouse_packing')
            ->with(['parentOrder.buyer', 'store', 'items.product', 'warehouseStaff', 'qcRejectedBy'])
            ->latest()
            ->get();

        $shippedOrders = SubOrder::where('status', 'shipped')
            ->with(['parentOrder.buyer', 'store', 'warehouseStaff', 'items'])
            ->latest('shipped_at')
            ->take(20)
            ->get();

        return view('admin.warehouse-qc', compact('tab', 'queueOrders', 'shippedOrders'));
    }

    public function uploadQcPhoto(Request $request, SubOrder $subOrder): RedirectResponse
    {
        if ($subOrder->status !== 'at_warehouse_packing') {
            return back()->with('error', 'Pesanan ini tidak berada dalam antrean QC Gudang.');
        }

        $request->validate([
            'qc_photo' => ['required', 'image', 'max:5120'],
        ]);

        $path = $request->file('qc_photo')->store('warehouse/qc', 'public');

        $subOrder->update([
            'warehouse_qc_photo_url' => 'storage/' . $path,
            'warehouse_staff_id' => $request->user()->id,
            'qc_rejection_reason' => null,
            'qc_rejected_at' => null,
            'qc_rejected_by' => null,
        ]);

        return back()->with('success', "Foto bukti QC sebelum dipeti kayu untuk {$subOrder->sub_order_number} berhasil diunggah.");
    }

    public function shipOrder(Request $request, SubOrder $subOrder): RedirectResponse
    {
        if ($subOrder->status !== 'at_warehouse_packing') {
            return back()->with('error', 'Pesanan ini tidak berada dalam antrean packing gudang.');
        }

        $validated = $request->validate([
            'tracking_number' => ['required', 'string', 'min:5', 'max:100'],
            'qc_photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $qcPhotoUrl = $subOrder->warehouse_qc_photo_url;
        if ($request->hasFile('qc_photo')) {
            $path = $request->file('qc_photo')->store('warehouse/qc', 'public');
            $qcPhotoUrl = 'storage/' . $path;
        }

        if (empty($qcPhotoUrl)) {
            return back()->with('error', 'Wajib mengunggah foto bukti QC fisik sebelum barang dikirim!');
        }

        $subOrder->update([
            'warehouse_qc_photo_url' => $qcPhotoUrl,
            'warehouse_staff_id' => $request->user()->id,
            'tracking_number' => trim($validated['tracking_number']),
            'status' => 'shipped',
            'shipped_at' => now(),
            'qc_rejection_reason' => null,
            'qc_rejected_at' => null,
            'qc_rejected_by' => null,
            'warehouse_return_reason' => null,
        ]);

        return back()->with('success', "Nomor resi {$validated['tracking_number']} disimpan. Pesanan {$subOrder->sub_order_number} kini berstatus Dikirim.");
    }

    public function rejectQc(Request $request, SubOrder $subOrder): RedirectResponse
    {
        if ($subOrder->status !== 'at_warehouse_packing') {
            return back()->with('error', 'Pesanan ini tidak berada dalam antrean QC Gudang.');
        }

        if (empty($subOrder->warehouse_qc_photo_url)) {
            return back()->with('error', 'QC hanya dapat ditolak setelah Staff Gudang mengunggah foto bukti QC.');
        }

        $validated = $request->validate([
            'qc_rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $subOrder->update([
            'warehouse_qc_photo_url' => null,
            'qc_rejection_reason' => trim($validated['qc_rejection_reason']),
            'qc_rejected_at' => now(),
            'qc_rejected_by' => $request->user()->id,
        ]);

        return back()->with('success', "Hasil QC {$subOrder->sub_order_number} ditolak dan dikembalikan ke Staff Gudang untuk pemeriksaan ulang.");
    }

    public function returnToSeller(Request $request, SubOrder $subOrder): RedirectResponse
    {
        if ($subOrder->status !== 'at_warehouse_packing') {
            return back()->with('error', 'Pesanan ini tidak berada dalam antrean QC Gudang.');
        }

        $validated = $request->validate([
            'warehouse_return_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $subOrder->update([
            'status' => 'in_production',
            'warehouse_qc_photo_url' => null,
            'warehouse_staff_id' => $request->user()->id,
            'warehouse_return_reason' => trim($validated['warehouse_return_reason']),
            'qc_rejection_reason' => null,
            'qc_rejected_at' => null,
            'qc_rejected_by' => null,
        ]);

        return back()->with('success', "Pesanan {$subOrder->sub_order_number} dikembalikan ke pengrajin ({$subOrder->store->name}) untuk perbaikan/penggantian.");
    }
}
