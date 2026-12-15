<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\ParentOrder;
use App\Services\DuitkuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function __construct(
        protected DuitkuService $duitkuService
    ) {}

    public function show(Request $request, string $invoiceNumber): View|RedirectResponse
    {
        $parentOrder = ParentOrder::where('invoice_number', $invoiceNumber)
            ->where('buyer_id', $request->user()->id)
            ->with(['payment', 'subOrders.store', 'subOrders.items'])
            ->firstOrFail();

        if ($parentOrder->payment_status === 'paid') {
            return redirect()->route('buyer.orders.index')
                ->with('success', "Tagihan {$parentOrder->invoice_number} sudah lunas!");
        }

        return view('buyer.payment-qris', compact('parentOrder'));
    }

    public function status(Request $request, string $invoiceNumber): JsonResponse
    {
        $parentOrder = ParentOrder::where('invoice_number', $invoiceNumber)
            ->where('buyer_id', $request->user()->id)
            ->firstOrFail();

        return response()->json([
            'invoice_number' => $parentOrder->invoice_number,
            'payment_status' => $parentOrder->payment_status,
            'redirect_url' => route('buyer.orders.index'),
        ]);
    }

    public function checkStatus(Request $request, string $invoiceNumber): RedirectResponse|JsonResponse
    {
        $parentOrder = ParentOrder::where('invoice_number', $invoiceNumber)
            ->where('buyer_id', $request->user()->id)
            ->with('payment')
            ->firstOrFail();

        $result = $this->duitkuService->syncTransactionStatus($parentOrder);

        if ($request->wantsJson()) {
            return response()->json([
                'invoice_number' => $parentOrder->invoice_number,
                'payment_status' => $result['status'],
                'message' => $result['message'],
                'redirect_url' => route('buyer.orders.index'),
            ]);
        }

        if ($result['status'] === 'paid') {
            return redirect()->route('buyer.orders.index')
                ->with('success', $result['message']);
        }

        return redirect()->route('payment.show', $parentOrder->invoice_number)
            ->with('info', $result['message']);
    }

    public function simulateCallback(Request $request, string $invoiceNumber): RedirectResponse|JsonResponse
    {
        abort_unless(app()->environment(['local', 'testing']), 403, 'Simulasi hanya tersedia pada mode lokal.');

        $parentOrder = ParentOrder::where('invoice_number', $invoiceNumber)
            ->where('buyer_id', $request->user()->id)
            ->with('payment')
            ->firstOrFail();

        $merchantCode = (string) config('services.duitku.merchant_code', 'DS00000');
        $apiKey = (string) config('services.duitku.api_key', 'sandbox_api_key');
        $amount = (int) round((float) $parentOrder->grand_total);
        $signature = md5($merchantCode . $amount . $parentOrder->invoice_number . $apiKey);

        $simulatedPayload = [
            'merchantCode' => $merchantCode,
            'amount' => (string) $amount,
            'merchantOrderId' => $parentOrder->invoice_number,
            'productDetail' => 'Simulasi Pelunasan Presentasi KriyaDesa',
            'additionalParam' => '',
            'paymentCode' => $parentOrder->payment?->payment_method ?? 'SP',
            'resultCode' => '00',
            'merchantUserId' => $request->user()->email,
            'reference' => $parentOrder->payment?->duitku_reference ?? 'SIM-' . now()->timestamp,
            'signature' => $signature,
            'simulated_local' => true,
        ];

        $this->duitkuService->settlePaidOrder($parentOrder, $simulatedPayload, $signature);

        if ($request->wantsJson()) {
            return response()->json(['status' => 'paid']);
        }

        return redirect()->route('buyer.orders.index')
            ->with('success', "Simulasi Callback Lunas Duitku berhasil untuk {$parentOrder->invoice_number}! Stok telah dipotong dan pesanan diteruskan ke pengrajin.");
    }
}
