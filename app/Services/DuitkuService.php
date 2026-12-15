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

        $configuredCallback = (string) config('services.duitku.callback_url');
        $configuredReturn = (string) config('services.duitku.return_url');

        $callbackUrl = filter_var($configuredCallback, FILTER_VALIDATE_URL)
            ? $configuredCallback
            : url('/api/duitku/callback');

        $returnUrl = filter_var($configuredReturn, FILTER_VALIDATE_URL)
            ? $configuredReturn
            : url('/orders');

        if ($configuredCallback !== '' && $callbackUrl !== $configuredCallback) {
            Log::warning('DUITKU_CALLBACK_URL invalid, falling back to app url()', [
                'configured' => $configuredCallback,
                'fallback' => $callbackUrl,
            ]);
        }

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

    public function verifyCallbackSignature(string $merchantCode, string|int $amount, string $merchantOrderId, string $signature, array $payload = []): bool
    {
        $configuredMerchant = (string) config('services.duitku.merchant_code', 'DS00000');
        $apiKey = (string) config('services.duitku.api_key', 'sandbox_api_key');

        if ($merchantCode !== $configuredMerchant || $signature === '') {
            return false;
        }

        $normalizedSig = strtolower(trim($signature));

        $candidates = [
            // Legacy MD5
            md5($merchantCode . $amount . $merchantOrderId . $apiKey),
            // HMAC-SHA256 Formula V1 (default)
            hash_hmac('sha256', $merchantCode . $amount . $merchantOrderId, $apiKey),
        ];

        // HMAC-SHA256 Formula V2
        if (isset($payload['reference'], $payload['paymentCode'], $payload['resultCode'], $payload['publisherOrderId'])) {
            $v2String = $merchantCode
                . $amount
                . $merchantOrderId
                . (string) $payload['reference']
                . (string) $payload['paymentCode']
                . (string) $payload['resultCode']
                . (string) $payload['publisherOrderId'];
            $candidates[] = hash_hmac('sha256', $v2String, $apiKey);
        }

        foreach ($candidates as $expected) {
            if (hash_equals(strtolower($expected), $normalizedSig)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Sinkronisasi status transaksi langsung ke API Cek Transaksi Duitku.
     *
     * @return array{status: string, message: string, data?: array<string, mixed>}
     */
    public function syncTransactionStatus(ParentOrder $parentOrder): array
    {
        if ($parentOrder->payment_status === 'paid') {
            return [
                'status' => 'paid',
                'message' => "Tagihan {$parentOrder->invoice_number} sudah lunas.",
            ];
        }

        $merchantCode = (string) config('services.duitku.merchant_code', 'DS00000');
        $apiKey = (string) config('services.duitku.api_key', 'sandbox_api_key');
        $env = (string) config('services.duitku.env', 'sandbox');

        $isPlaceholderCreds = in_array($merchantCode, ['', 'DS00000'], true)
            || in_array($apiKey, ['', 'your_duitku_sandbox_api_key', 'sandbox_api_key'], true);

        $reference = (string) ($parentOrder->payment?->duitku_reference ?? '');
        if ($isPlaceholderCreds || str_starts_with($reference, 'DK-SIM-')) {
            return [
                'status' => $parentOrder->payment_status,
                'message' => 'Transaksi ini menggunakan QRIS simulasi lokal dan belum terhubung ke server Duitku.',
            ];
        }

        $endpoint = $env === 'production'
            ? 'https://passport.duitku.com/webapi/api/merchant/transactionStatus'
            : 'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus';

        $merchantOrderId = $parentOrder->invoice_number;

        // Coba HMAC-SHA256 terlebih dahulu, lalu fallback ke MD5 jika ditolak signature-nya
        $signatures = [
            hash_hmac('sha256', $merchantCode . $merchantOrderId, $apiKey),
            md5($merchantCode . $merchantOrderId . $apiKey),
        ];

        $lastError = 'Gagal memeriksa status ke Duitku.';

        foreach ($signatures as $signature) {
            try {
                $response = Http::timeout(15)->post($endpoint, [
                    'merchantCode' => $merchantCode,
                    'merchantOrderId' => $merchantOrderId,
                    'signature' => $signature,
                ]);

                if ($response->successful()) {
                    $data = $response->json() ?? [];
                    $statusCode = (string) ($data['statusCode'] ?? '');

                    if ($statusCode === '00') {
                        $this->settlePaidOrder($parentOrder, $data, $signature);

                        return [
                            'status' => 'paid',
                            'message' => "Pembayaran {$merchantOrderId} terkonfirmasi lunas dari Duitku!",
                            'data' => $data,
                        ];
                    }

                    if ($statusCode === '01') {
                        return [
                            'status' => 'unpaid',
                            'message' => 'Pembayaran masih berstatus menunggu (pending) di Duitku. Jika baru saja membayar, coba beberapa detik lagi.',
                            'data' => $data,
                        ];
                    }

                    return [
                        'status' => $parentOrder->payment_status,
                        'message' => 'Status dari Duitku: ' . ($data['statusMessage'] ?? "Kode {$statusCode}"),
                        'data' => $data,
                    ];
                }

                $lastError = 'Respons Duitku HTTP ' . $response->status();
                Log::warning('Duitku transactionStatus non-200', [
                    'merchant_order_id' => $merchantOrderId,
                    'status' => $response->status(),
                    'body' => $response->body(),
                ]);

                // Jika bukan error signature (401/400), tidak perlu coba signature alternatif
                if (! in_array($response->status(), [400, 401], true)) {
                    break;
                }
            } catch (\Throwable $e) {
                $lastError = 'Koneksi ke Duitku gagal: ' . $e->getMessage();
                Log::warning('Duitku transactionStatus exception', [
                    'merchant_order_id' => $merchantOrderId,
                    'error' => $e->getMessage(),
                ]);
                break;
            }
        }

        return [
            'status' => $parentOrder->payment_status,
            'message' => $lastError,
        ];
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
