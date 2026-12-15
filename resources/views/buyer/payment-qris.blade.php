<x-kriyadesa-layout :title="'Pembayaran QRIS ' . $parentOrder->invoice_number">
    @php
        $payment = $parentOrder->payment;
        $expiresAtIso = $payment?->expires_at?->toIso8601String() ?? now()->addMinutes(60)->toIso8601String();
    @endphp

    <div class="max-w-3xl mx-auto"
         x-data="{
            qrString: @js($payment?->qr_string ?? ''),
            statusUrl: '{{ route('payment.status', $parentOrder->invoice_number) }}',
            expiresAt: new Date('{{ $expiresAtIso }}').getTime(),
            countdownText: '--:--',
            paymentStatus: '{{ $parentOrder->payment_status }}',
            init() {
                this.renderQr();
                this.updateCountdown();
                setInterval(() => this.updateCountdown(), 1000);
                setInterval(() => this.pollStatus(), 4000);
            },
            renderQr() {
                const canvas = this.$refs.qrCanvas;
                if (window.QRCode && canvas && this.qrString) {
                    window.QRCode.toCanvas(canvas, this.qrString, {
                        width: 240,
                        margin: 2,
                        color: { dark: '#26211D', light: '#FFFFFF' }
                    });
                }
            },
            updateCountdown() {
                const diff = Math.max(0, Math.floor((this.expiresAt - Date.now()) / 1000));
                const mins = String(Math.floor(diff / 60)).padStart(2, '0');
                const secs = String(diff % 60).padStart(2, '0');
                this.countdownText = mins + ':' + secs;
            },
            async pollStatus() {
                try {
                    const res = await fetch(this.statusUrl, { headers: { 'Accept': 'application/json' } });
                    if (res.ok) {
                        const data = await res.json();
                        this.paymentStatus = data.payment_status;
                        if (data.payment_status === 'paid') {
                            window.location.href = data.redirect_url;
                        }
                    }
                } catch (e) {}
            }
         }">
        <div class="bg-white border border-[#E8DFD5] rounded-3xl p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E8DFD5]">
                <div>
                    <span class="inline-block px-3 py-1 rounded-full text-xs font-bold bg-[#FEF3C7] text-[#B45309] mb-1">
                        Direct QRIS Duitku
                    </span>
                    <h1 class="text-xl font-extrabold text-[#26211D]">Invoice #{{ $parentOrder->invoice_number }}</h1>
                    <p class="text-xs text-[#6E655F]">Ref Duitku: {{ $payment?->duitku_reference ?? '-' }}</p>
                </div>
                <div class="text-left sm:text-right">
                    <p class="text-xs text-[#6E655F]">Batas Waktu Pembayaran</p>
                    <p class="text-2xl font-mono font-extrabold text-[#B85032]" x-text="countdownText"></p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center">
                <!-- QR Code Box -->
                <div class="md:col-span-5 flex flex-col items-center p-5 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                    <div class="mb-3 flex items-center gap-2">
                        <span class="px-2.5 py-1 rounded-lg bg-[#26211D] text-white text-xs font-extrabold tracking-widest">QRIS</span>
                        <span class="text-xs font-semibold text-[#6E655F]">Duitku Direct</span>
                    </div>

                    <div class="p-3 bg-white rounded-2xl border border-[#E8DFD5] shadow-sm">
                        <canvas x-ref="qrCanvas"></canvas>
                    </div>

                    <p class="text-xs text-[#6E655F] text-center mt-3">
                        Pindai kode QR di atas menggunakan aplikasi GoPay, OVO, DANA, ShopeePay, atau Mobile Banking.
                    </p>
                    <div class="mt-2 inline-flex items-center gap-2 text-[11px] font-semibold text-[#2E6F40]">
                        <span class="w-2 h-2 rounded-full bg-[#2E6F40] animate-pulse"></span>
                        Mengecek status pembayaran otomatis...
                    </div>
                </div>

                <!-- Order Breakdown -->
                <div class="md:col-span-7 space-y-4">
                    <div class="p-4 rounded-2xl bg-[#FAF7F2] border border-[#E8DFD5]">
                        <p class="text-xs text-[#6E655F]">Total Tagihan Gabungan</p>
                        <p class="text-3xl font-extrabold text-[#B85032]">
                            Rp {{ number_format((float) $parentOrder->grand_total, 0, ',', '.') }}
                        </p>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between text-[#6E655F]">
                            <span>Total Harga Produk ({{ $parentOrder->subOrders->count() }} Lapak)</span>
                            <span class="font-semibold text-[#26211D]">Rp {{ number_format((float) $parentOrder->total_product_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#6E655F]">
                            <span>Total Packing Peti Kayu</span>
                            <span class="font-semibold text-[#B45309]">Rp {{ number_format((float) $parentOrder->total_packing_amount, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#6E655F]">
                            <span>Total Ongkos Kirim (Gudang BUMDes)</span>
                            <span class="font-semibold text-[#26211D]">Rp {{ number_format((float) $parentOrder->total_shipping_amount, 0, ',', '.') }}</span>
                        </div>
                    </div>

                    <div class="border-t border-[#E8DFD5] pt-3 space-y-2">
                        <p class="text-xs font-bold text-[#26211D]">Rincian Sub-Order Per Lapak:</p>
                        @foreach ($parentOrder->subOrders as $sub)
                            <div class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-[#FAF7F2] border border-[#E8DFD5]">
                                <div>
                                    <p class="font-bold text-[#26211D]">{{ $sub->store->name }}</p>
                                    <p class="text-[#6E655F]">{{ $sub->sub_order_number }} • {{ $sub->shipping_courier }}</p>
                                </div>
                                <span class="font-bold text-[#26211D]">
                                    Rp {{ number_format((float) $sub->subtotal_product + (float) $sub->shipping_cost + (float) $sub->wooden_crate_cost, 0, ',', '.') }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    @if (app()->environment('local'))
                        <div class="pt-3 border-t border-[#E8DFD5]">
                            <form method="POST" action="{{ route('payment.simulate', $parentOrder->invoice_number) }}">
                                @csrf
                                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#2E6F40] hover:bg-[#245732] text-white font-semibold text-xs transition">
                                    Simulasikan Callback Lunas Duitku (Mode Demo Lokal)
                                </button>
                            </form>
                        </div>
                    @endif

                    <div class="pt-3 border-t border-[#E8DFD5]">
                        <form method="POST" action="{{ route('payment.check', $parentOrder->invoice_number) }}">
                            @csrf
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-[#B85032] hover:bg-[#9E4228] text-white font-semibold text-xs transition">
                                Sudah Bayar? Cek Status Pembayaran ke Duitku
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-kriyadesa-layout>
