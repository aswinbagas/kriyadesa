<?php

namespace App\Http\Middleware;

use App\Models\Store;
use App\Models\StoreOperator;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureStoreAccess
{
    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $store = null;
        $isOperator = false;
        $operatorRecord = null;
        $accessibleStores = collect();

        if ($user->role === 'seller') {
            $store = Store::where('owner_user_id', $user->id)->first();
            if ($store) {
                $accessibleStores = collect([$store]);
            }
        } elseif (in_array($user->role, ['admin_bumdes', 'warehouse_staff'], true)) {
            $operatorRecords = StoreOperator::with('store')
                ->where('operator_user_id', $user->id)
                ->get();

            if ($operatorRecords->isEmpty()) {
                abort(403, 'Anda belum ditugaskan sebagai operator pendamping lapak manapun.');
            }

            $accessibleStores = $operatorRecords->pluck('store')->filter();

            $requestedStoreId = $request->integer('switch_store') ?: (int) session('active_seller_store_id');
            $operatorRecord = $requestedStoreId
                ? $operatorRecords->firstWhere('store_id', $requestedStoreId)
                : null;

            if (! $operatorRecord) {
                $operatorRecord = $operatorRecords->first();
            }

            if ($operatorRecord) {
                $store = $operatorRecord->store;
                $isOperator = true;
                session(['active_seller_store_id' => $store->id]);

                if ($permission === 'products' && ! $operatorRecord->can_manage_products) {
                    abort(403, 'Akun operator Anda tidak memiliki izin mengelola produk lapak ini.');
                }

                if ($permission === 'orders' && ! $operatorRecord->can_manage_orders) {
                    abort(403, 'Akun operator Anda tidak memiliki izin mengelola pesanan lapak ini.');
                }
            }
        } else {
            abort(403, 'Hanya pemilik lapak atau operator pendamping yang dapat mengakses Seller Center.');
        }

        if (! $store && ! $request->routeIs('seller.settings*')) {
            return redirect()->route('seller.settings.edit')
                ->with('info', 'Silakan lengkapi profil lapak pengrajin Anda terlebih dahulu.');
        }

        $request->attributes->set('activeStore', $store);
        $request->attributes->set('isStoreOperator', $isOperator);
        $request->attributes->set('storeOperatorRecord', $operatorRecord);

        View::share('activeStore', $store);
        View::share('isStoreOperator', $isOperator);
        View::share('storeOperatorRecord', $operatorRecord);
        View::share('accessibleStores', $accessibleStores);

        return $next($request);
    }
}
