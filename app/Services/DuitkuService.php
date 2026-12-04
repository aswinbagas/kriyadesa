<?php

namespace App\Services;

use App\Models\ParentOrder;
use App\Models\Payment;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class DuitkuService
{
    public function createQrisInquiry(ParentOrder $parentOrder): Payment
    {
        $merchantCode = (string) config('services.duitku.merchant_code', 'DS00000');
        $apiKey = (string) config('services.duitku.api_key', 'sandbox_api_key');
        $paymentMethod = (string) config('services.duitku.payment_method', 'SP');
        $expiryMinutes = (int) config('services.duitku.expiry_period', 60);
        $env = (string) config('services.duitku.env', 'sandbox');

        $merchantOrderId = $parentOrder->invoice_number;
        $paymentAmount = (int) round((float) $parentOrder->grand_total);
        $signature = md5($merchantCode . $merchantOrderId . $paymentAmount . $apiKey);

        $callbackUrl = config('services.duitku.callback_url') ?: url('/api/duitku/callback');
        $returnUrl = config('services.duitku.return_url') ?: url('/orders');

        $buyer = $parentOrder->buyer;
        $addressSnapshot = $parentOrder->shipping_address_snapshot ?? [];

        $endpoint = $env === 'production'
            ? 'https://passport.duitku.com/webapi/api/merchant/v2/inquiry'
            : 'https://sandbox.duitku.com/webapi/api/merchant/v2/inquiry';

        $payload = [
            'merchantCode' => $merchantCode,
            'paymentAmount' => $paymentAmount,
            'paymentMethod' => $paymentMethod,
            'merchantOrderId' => $merchantOrderId,
            'productDetails' => 'Pembayaran Kerajinan Gerabah KriyaDesa #' . $merchantOrderId,
            'email' => $buyer->email,
            'phoneNumber' => $buyer->phone,
            'customerVaName' => $addressSnapshot['recipient_name'] ?? $buyer->name,
            'callbackUrl' => $callbackUrl,
            'returnUrl' => $returnUrl,
            'signature' => $signature,
            'expiryPeriod' => $expiryMinutes,
        ];

        $duitkuReference = null;
        $qrString = null;

        $isPlaceholderCreds = in_array($merchantCode, ['', 'DS00000'], true)
            || in_array($apiKey, ['', 'your_duitku_sandbox_api_key', 'sandbox_api_key'], true);

        if (! $isPlaceholderCreds) {
            try {
                $response = Http::timeout(15)->post($endpoint, $payload);
                if ($response->successful()) {
                    $data = $response->json();
                    if (($data['statusCode'] ?? null) === '00' && ! empty($data['qrString'])) {
                        $duitkuReference = $data['reference'] ?? null;
                        $qrString = $data['qrString'];
                    } else {
                        Log::warning('Duitku Inquiry non-00 response', ['response' => $data]);
                    }
                } else {
                    Log::warning('Duitku Inquiry HTTP failure', ['status' => $response->status(), 'body' => $response->body()]);
                }
            } catch (\Throwable $e) {
                Log::warning('Duitku Inquiry connection failed, falling back in local mode', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (empty($qrString)) {
            $duitkuReference = 'DK-SIM-' . strtoupper(Str::random(10));
            $qrString = $this->buildFallbackQrisPayload($merchantOrderId, $paymentAmount, $duitkuReference);
        }

        return Payment::create([
            'parent_order_id' => $parentOrder->id,
            'merchant_order_id' => $merchantOrderId,
            'duitku_reference' => $duitkuReference,
            'payment_method' => $paymentMethod,
            'amount' => $paymentAmount,
            'qr_string' => $qrString,
            'expires_at' => now()->addMinutes($expiryMinutes),
        ]);
    }

    public function verifyCallbackSignature(string $merchantCode, string|int $amount, string $merchantOrderId, string $signature): bool
    {
        $configuredMerchant = (string) config('services.duitku.merchant_code', 'DS00000');
        $apiKey = (string) config('services.duitku.api_key', 'sandbox_api_key');

        if ($merchantCode !== $configuredMerchant) {
            return false;
        }

        $expectedSignature = md5($merchantCode . $amount . $merchantOrderId . $apiKey);

        return hash_equals($expectedSignature, $signature);
    }

    /**
     * Eksekusi pelunasan atomik (dipanggil oleh webhook Duitku maupun tombol simulasi lokal).
     */
    public function settlePaidOrder(ParentOrder $parentOrder, array $callbackPayload = [], ?string $signature = null): ParentOrder
    {
        return DB::transaction(function () use ($parentOrder, $callbackPayload, $signature) {
            /** @var ParentOrder $lockedOrder */
            $lockedOrder = ParentOrder::where('id', $parentOrder->id)
                ->lockForUpdate()
                ->with(['payment', 'subOrders.items'])
                ->firstOrFail();

            if ($lockedOrder->payment_status === 'paid') {
                return $lockedOrder;
            }

            if ($lockedOrder->payment) {
                $lockedOrder->payment->update([
                    'result_code' => '00',
                    'callback_signature' => $signature ?? $lockedOrder->payment->callback_signature,
                    'raw_callback_payload' => ! empty($callbackPayload) ? $callbackPayload : $lockedOrder->payment->raw_callback_payload,
                    'paid_at' => now(),
                ]);
            }

            $lockedOrder->update([
                'payment_status' => 'paid',
            ]);

            foreach ($lockedOrder->subOrders as $subOrder) {
                if ($subOrder->status === 'unpaid') {
                    $subOrder->update([
                        'status' => 'paid_waiting_seller',
                        'payout_status' => 'held',
                    ]);
                }

                foreach ($subOrder->items as $item) {
                    /** @var Product|null $product */
                    $product = Product::where('id', $item->product_id)->lockForUpdate()->first();
                    if ($product && $product->availability_type === 'ready_stock') {
                        $newStock = max(0, (int) $product->stock - (int) $item->quantity);
                        $product->update(['stock' => $newStock]);
                    }
                }
            }

            return $lockedOrder->fresh(['payment', 'subOrders']);
        });
    }

    private function buildFallbackQrisPayload(string $invoiceNumber, int $amount, string $reference): string
    {
        $merchantName = 'KRIYADESA BUMDES';
        $city = 'MALANG';

        return implode('', [
            '000201010212',
            '26580016ID.CO.DUITKU.WWW01189360050300000898740214',
            substr(str_pad($reference, 14, '0'), 0, 14),
            '0303UMI',
            '520457125303360',
            '54', str_pad((string) strlen((string) $amount), 2, '0', STR_PAD_LEFT), (string) $amount,
            '5802ID',
            '59', str_pad((string) strlen($merchantName), 2, '0', STR_PAD_LEFT), $merchantName,
            '60', str_pad((string) strlen($city), 2, '0', STR_PAD_LEFT), $city,
            '62', str_pad((string) (4 + strlen($invoiceNumber)), 2, '0', STR_PAD_LEFT),
            '01', str_pad((string) strlen($invoiceNumber), 2, '0', STR_PAD_LEFT), $invoiceNumber,
            '6304ABCD',
        ]);
    }
}
