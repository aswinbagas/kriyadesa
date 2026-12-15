<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\ParentOrder;
use App\Services\DuitkuService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class DuitkuCallbackController extends Controller
{
    public function __construct(
        protected DuitkuService $duitkuService
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $merchantCode = (string) $request->input('merchantCode', '');
        $amount = (string) $request->input('amount', '');
        $merchantOrderId = (string) $request->input('merchantOrderId', '');
        $resultCode = (string) $request->input('resultCode', '');
        $signature = (string) $request->input('signature', '');

        Log::info('Duitku callback received', [
            'merchantCode' => $merchantCode,
            'merchantOrderId' => $merchantOrderId,
            'amount' => $amount,
            'resultCode' => $resultCode,
            'paymentCode' => $request->input('paymentCode'),
        ]);

        if (! $merchantCode || ! $amount || ! $merchantOrderId || ! $signature) {
            Log::warning('Duitku callback missing required fields', [
                'keys' => array_keys($request->all()),
            ]);

            return response()->json(['message' => 'Missing required callback fields'], 400);
        }

        if (! $this->duitkuService->verifyCallbackSignature($merchantCode, $amount, $merchantOrderId, $signature, $request->all())) {
            Log::warning('Duitku callback invalid signature', [
                'merchantCode' => $merchantCode,
                'merchantOrderId' => $merchantOrderId,
                'amount' => $amount,
                'resultCode' => $resultCode,
            ]);

            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $parentOrder = ParentOrder::where('invoice_number', $merchantOrderId)
            ->with('payment')
            ->first();

        if (! $parentOrder) {
            Log::warning('Duitku callback order not found', [
                'merchantOrderId' => $merchantOrderId,
            ]);

            return response()->json(['message' => 'Order not found'], 404);
        }

        if ($resultCode === '00') {
            $this->duitkuService->settlePaidOrder($parentOrder, $request->all(), $signature);

            return response()->json(['message' => 'OK']);
        }

        if ($parentOrder->payment) {
            $parentOrder->payment->update([
                'result_code' => $resultCode,
                'callback_signature' => $signature,
                'raw_callback_payload' => $request->all(),
            ]);
        }

        if ($parentOrder->payment_status === 'unpaid') {
            $parentOrder->update(['payment_status' => 'failed']);
            $parentOrder->subOrders()->where('status', 'unpaid')->update([
                'status' => 'cancelled',
                'payout_status' => 'refunded',
            ]);
        }

        return response()->json(['message' => 'Callback recorded']);
    }
}
