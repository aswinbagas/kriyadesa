<?php

use App\Http\Controllers\Admin\DisputeController as AdminDisputeController;
use App\Http\Controllers\Admin\PayoutController as AdminPayoutController;
use App\Http\Controllers\Admin\StoreManagementController;
use App\Http\Controllers\Admin\WarehouseQcController;
use App\Http\Controllers\Buyer\CartController;
use App\Http\Controllers\Buyer\CheckoutController;
use App\Http\Controllers\Buyer\HomeController;
use App\Http\Controllers\Buyer\OrderController as BuyerOrderController;
use App\Http\Controllers\Buyer\PaymentController;
use App\Http\Controllers\Buyer\ProductDetailController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Seller\DashboardController as SellerDashboardController;
use App\Http\Controllers\Seller\OrderController as SellerOrderController;
use App\Http\Controllers\Seller\ProductController as SellerProductController;
use App\Http\Controllers\Seller\StoreSettingController;
use App\Http\Controllers\Webhook\DuitkuCallbackController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

// Public Storage Fallback (Railway Volume & SVG/Media MIME types)
Route::get('/storage/{path}', function (string $path) {
    $normalized = ltrim(str_replace('\\', '/', $path), '/');
    if ($normalized === '') {
        abort(404);
    }

    foreach (explode('/', $normalized) as $segment) {
        if ($segment === '' || $segment === '.' || $segment === '..' || str_starts_with($segment, '.')) {
            abort(404);
        }
    }

    $disk = Storage::disk('public');

    if (! $disk->exists($normalized)) {
        $seedPath = storage_path('seed-public/' . $normalized);
        if (! is_file($seedPath)) {
            abort(404);
        }

        $dir = dirname($normalized);
        if ($dir !== '.' && $dir !== '') {
            $disk->makeDirectory($dir);
        }
        $disk->put($normalized, (string) file_get_contents($seedPath));
    }

    $fullPath = $disk->path($normalized);
    $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
    $mimeTypes = [
        'svg' => 'image/svg+xml',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'mp4' => 'video/mp4',
        'webm' => 'video/webm',
    ];

    $headers = [
        'Cache-Control' => 'public, max-age=86400',
    ];

    if (isset($mimeTypes[$ext])) {
        $headers['Content-Type'] = $mimeTypes[$ext];
    }

    return response()->file($fullPath, $headers);
})->where('path', '.*')->name('storage.serve');

// Public Buyer Marketplace Routes
Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/lapak/{slug}', [HomeController::class, 'storeProfile'])->name('store.show');
Route::get('/produk/{slug}', [ProductDetailController::class, 'show'])->name('product.show');

// Duitku Webhook Callback (CSRF exempt in bootstrap/app.php)
Route::post('/api/duitku/callback', [DuitkuCallbackController::class, 'handle'])->name('duitku.callback');

// Role-aware dashboard redirect
Route::get('/dashboard', function () {
    $user = auth()->user();
    if (! $user) {
        return redirect()->route('login');
    }

    return match ($user->role) {
        'admin_bumdes' => redirect()->route('admin.payouts.index'),
        'warehouse_staff' => redirect()->route('warehouse.qc.index'),
        'seller' => redirect()->route('seller.dashboard'),
        default => redirect()->route('buyer.orders.index'),
    };
})->middleware('auth')->name('dashboard');

// Authenticated Buyer Routes
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Cart
    Route::get('/cart', [CartController::class, 'index'])->name('cart.index');
    Route::post('/cart', [CartController::class, 'store'])->name('cart.store');
    Route::patch('/cart/{cartItem}', [CartController::class, 'update'])->name('cart.update');
    Route::delete('/cart/{cartItem}', [CartController::class, 'destroy'])->name('cart.destroy');

    // Checkout & Addresses
    Route::get('/checkout', [CheckoutController::class, 'index'])->name('checkout.index');
    Route::post('/checkout/addresses', [CheckoutController::class, 'storeAddress'])->name('checkout.addresses.store');
    Route::post('/checkout/preview', [CheckoutController::class, 'preview'])->name('checkout.preview');
    Route::post('/checkout', [CheckoutController::class, 'process'])->name('checkout.process');

    // Direct QRIS Payment & Polling
    Route::get('/orders/{invoice_number}/pay', [PaymentController::class, 'show'])->name('payment.show');
    Route::get('/orders/{invoice_number}/status', [PaymentController::class, 'status'])->name('payment.status');
    Route::post('/orders/{invoice_number}/check-status', [PaymentController::class, 'checkStatus'])->name('payment.check');
    Route::post('/orders/{invoice_number}/simulate-callback', [PaymentController::class, 'simulateCallback'])->name('payment.simulate');

    // Buyer Orders, Confirmation, Disputes, Reviews
    Route::get('/orders', [BuyerOrderController::class, 'index'])->name('buyer.orders.index');
    Route::get('/orders/sub/{subOrder}', [BuyerOrderController::class, 'show'])->name('buyer.orders.show');
    Route::post('/orders/sub/{subOrder}/confirm', [BuyerOrderController::class, 'confirmReceived'])->name('buyer.orders.confirm');
    Route::post('/orders/sub/{subOrder}/dispute', [BuyerOrderController::class, 'storeDispute'])->name('buyer.orders.dispute');
    Route::post('/orders/items/{orderItem}/review', [BuyerOrderController::class, 'storeReview'])->name('buyer.orders.review');
});

// Seller Center & Co-Managed Storefront (seller OR assigned store_operators)
Route::prefix('seller')->name('seller.')->middleware(['auth', 'store.access'])->group(function () {
    Route::get('/', [SellerDashboardController::class, 'index'])->name('dashboard');
    Route::get('/settings', [StoreSettingController::class, 'edit'])->name('settings.edit');
    Route::post('/settings', [StoreSettingController::class, 'update'])->name('settings.update');

    Route::middleware('store.access:products')->group(function () {
        Route::get('/products', [SellerProductController::class, 'index'])->name('products.index');
        Route::get('/products/create', [SellerProductController::class, 'create'])->name('products.create');
        Route::post('/products', [SellerProductController::class, 'store'])->name('products.store');
        Route::get('/products/{product}/edit', [SellerProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{product}', [SellerProductController::class, 'update'])->name('products.update');
        Route::delete('/products/{product}', [SellerProductController::class, 'destroy'])->name('products.destroy');
    });

    Route::middleware('store.access:orders')->group(function () {
        Route::get('/orders', [SellerOrderController::class, 'index'])->name('orders.index');
        Route::post('/orders/{subOrder}/accept', [SellerOrderController::class, 'acceptOrder'])->name('orders.accept');
        Route::post('/orders/{subOrder}/reject', [SellerOrderController::class, 'rejectOrder'])->name('orders.reject');
        Route::post('/orders/{subOrder}/deliver-warehouse', [SellerOrderController::class, 'deliverToWarehouse'])->name('orders.deliver');
    });
});

// Gudang BUMDes (warehouse_staff & admin_bumdes)
Route::prefix('warehouse')->name('warehouse.')->middleware(['auth', 'role:warehouse_staff,admin_bumdes'])->group(function () {
    Route::get('/qc', [WarehouseQcController::class, 'index'])->name('qc.index');

    // Eksekusi fisik QC & Pengiriman (khusus warehouse_staff)
    Route::middleware('role:warehouse_staff')->group(function () {
        Route::post('/qc/{subOrder}/photo', [WarehouseQcController::class, 'uploadQcPhoto'])->name('qc.photo');
        Route::post('/qc/{subOrder}/ship', [WarehouseQcController::class, 'shipOrder'])->name('qc.ship');
        Route::post('/qc/{subOrder}/return-seller', [WarehouseQcController::class, 'returnToSeller'])->name('qc.return-seller');
    });

    // Penolakan hasil QC oleh pengawas (khusus admin_bumdes)
    Route::middleware('role:admin_bumdes')->group(function () {
        Route::post('/qc/{subOrder}/reject', [WarehouseQcController::class, 'rejectQc'])->name('qc.reject');
    });
});

// Admin BUMDes (Super Admin & Bendahara)
Route::prefix('admin')->name('admin.')->middleware(['auth', 'role:admin_bumdes'])->group(function () {
    Route::get('/stores', [StoreManagementController::class, 'index'])->name('stores.index');
    Route::patch('/stores/{store}/status', [StoreManagementController::class, 'updateStatus'])->name('stores.status');
    Route::post('/stores/{store}/operators', [StoreManagementController::class, 'assignOperator'])->name('stores.operators.assign');
    Route::delete('/stores/{store}/operators/{storeOperator}', [StoreManagementController::class, 'removeOperator'])->name('stores.operators.remove');

    Route::get('/payouts', [AdminPayoutController::class, 'index'])->name('payouts.index');
    Route::post('/payouts/{subOrder}/process', [AdminPayoutController::class, 'process'])->name('payouts.process');

    Route::get('/disputes', [AdminDisputeController::class, 'index'])->name('disputes.index');
    Route::get('/disputes/{dispute}', [AdminDisputeController::class, 'show'])->name('disputes.show');
    Route::post('/disputes/{dispute}/resolve', [AdminDisputeController::class, 'resolve'])->name('disputes.resolve');
});

require __DIR__.'/auth.php';
