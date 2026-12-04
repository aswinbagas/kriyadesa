<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Store;
use App\Models\StoreOperator;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StoreManagementController extends Controller
{
    public function index(): View
    {
        $stores = Store::with(['owner', 'operators.operator'])
            ->withCount(['products', 'subOrders'])
            ->latest()
            ->get();

        $eligibleOperators = User::whereIn('role', ['admin_bumdes', 'warehouse_staff'])
            ->orderBy('name')
            ->get();

        return view('admin.stores', compact('stores', 'eligibleOperators'));
    }

    public function updateStatus(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,active,suspended'],
        ]);

        $store->update(['status' => $validated['status']]);

        return back()->with('success', "Status lapak {$store->name} diperbarui menjadi {$validated['status']}.");
    }

    public function assignOperator(Request $request, Store $store): RedirectResponse
    {
        $validated = $request->validate([
            'operator_user_id' => ['required', 'exists:users,id'],
            'can_manage_products' => ['nullable', 'boolean'],
            'can_manage_orders' => ['nullable', 'boolean'],
            'can_chat' => ['nullable', 'boolean'],
        ]);

        $operatorUser = User::findOrFail($validated['operator_user_id']);
        if (! in_array($operatorUser->role, ['admin_bumdes', 'warehouse_staff'], true)) {
            return back()->with('error', 'Operator pendamping hanya dapat dipilih dari staf BUMDes atau staf gudang.');
        }

        StoreOperator::updateOrCreate(
            [
                'store_id' => $store->id,
                'operator_user_id' => $operatorUser->id,
            ],
            [
                'can_manage_products' => $request->boolean('can_manage_products', true),
                'can_manage_orders' => $request->boolean('can_manage_orders', true),
                'can_chat' => $request->boolean('can_chat', true),
            ]
        );

        return back()->with('success', "{$operatorUser->name} berhasil ditugaskan sebagai operator pendamping {$store->name}.");
    }

    public function removeOperator(Store $store, StoreOperator $storeOperator): RedirectResponse
    {
        abort_if($storeOperator->store_id !== $store->id, 404);

        $storeOperator->delete();

        return back()->with('success', 'Operator pendamping dihapus dari lapak.');
    }
}
