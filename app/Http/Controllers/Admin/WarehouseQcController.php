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
            ->with(['parentOrder.buyer', 'store', 'items.product'])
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
        ]);

        return back()->with('success', "Nomor resi {$validated['tracking_number']} disimpan. Pesanan {$subOrder->sub_order_number} kini berstatus Dikirim.");
    }
}
