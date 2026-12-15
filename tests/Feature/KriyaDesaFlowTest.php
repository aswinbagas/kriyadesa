<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Dispute;
use App\Models\ParentOrder;
use App\Models\Product;
use App\Models\Store;
use App\Models\SubOrder;
use App\Models\User;
use App\Services\ShippingCalcService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KriyaDesaFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);
    }

    public function test_public_marketplace_catalog_and_store_pages_render(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Guci Terakota Ukir Klasik 60cm')
            ->assertSee('Profil Desa Sentra Gerabah')
            ->assertSee('Dusun Krajan');
        $this->get('/lapak/lapak-pak-budi')->assertOk()->assertSee('Lapak Pak Budi');
        $this->get('/produk/guci-terakota-ukir-klasik-60cm')->assertOk()->assertSee('Wajib Packing Kayu');
    }

    public function test_shipping_calc_service_crate_volumetric_and_wholesale_tier(): void
    {
        $service = app(ShippingCalcService::class);

        // Suvenir mini: price 9500, tier >= 20 = 7500, max_items_per_crate = 20, wooden_crate_fee = 20000
        $suvenir = Product::where('slug', 'suvenir-pot-mini-kaktus-lilin-grosir')->firstOrFail();

        $metrics = $service->calculateItemMetrics($suvenir, 25, true);
        // 25 items / 20 per crate => 2 crates
        $this->assertEquals(2, $metrics['crate_count']);
        $this->assertEquals(40000, $metrics['crate_cost']);
        $this->assertEquals(7500, $metrics['unit_price']);
        $this->assertEquals(187500, $metrics['subtotal']);

        // actual = 140 * 25 = 3500g; volumetric = ((8*8*7*25)/6000)*1000 = 1866.67g
        // crate wood = 2 * 1500 = 3000g; chargeable = 3500 + 3000 = 6500g -> billed 7 kg
        $this->assertEquals(6500, $metrics['chargeable_weight_gram']);
        $this->assertEquals(7, $service->calculateSubOrderBilledWeightKg([$metrics]));
    }

    public function test_full_multivendor_checkout_webhook_qc_payout_and_review_flow(): void
    {
        $buyer = User::where('email', 'pembeli@kriyadesa.test')->firstOrFail();
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $melati = User::where('email', 'melati@kriyadesa.test')->firstOrFail();
        $warehouse = User::where('email', 'gudang@kriyadesa.test')->firstOrFail();
        $admin = User::where('email', 'admin@kriyadesa.test')->firstOrFail();

        $guci = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();
        $pot = Product::where('slug', 'pot-terakota-silinder-minimalis-25cm')->firstOrFail();

        $initialGuciStock = $guci->stock; // 6
        $initialPotStock = $pot->stock;   // 30

        // 1. Buyer adds items from 2 different stores to cart
        $this->actingAs($buyer)->post('/cart', [
            'product_id' => $guci->id,
            'quantity' => 1,
            'use_wooden_crate' => 1,
        ])->assertRedirect('/cart');

        $this->actingAs($buyer)->post('/cart', [
            'product_id' => $pot->id,
            'quantity' => 2,
            'use_wooden_crate' => 1,
        ])->assertRedirect('/cart');

        $address = $buyer->addresses()->firstOrFail();

        // 2. Buyer checks out
        $response = $this->actingAs($buyer)->post('/checkout', [
            'address_id' => $address->id,
            'couriers' => [
                $guci->store_id => 'JNE|REG',
                $pot->store_id => 'POS|KILAT',
            ],
        ]);

        $parentOrder = ParentOrder::with(['payment', 'subOrders'])->latest('id')->firstOrFail();
        $response->assertRedirect(route('payment.show', $parentOrder->invoice_number));

        $this->assertCount(2, $parentOrder->subOrders);
        $this->assertEquals('unpaid', $parentOrder->payment_status);

        // Stock must NOT be deducted yet while unpaid!
        $this->assertEquals($initialGuciStock, $guci->fresh()->stock);
        $this->assertEquals($initialPotStock, $pot->fresh()->stock);

        // Payment QRIS page renders
        $this->actingAs($buyer)->get(route('payment.show', $parentOrder->invoice_number))
            ->assertOk()
            ->assertSee($parentOrder->invoice_number);

        // 3. Duitku Webhook callback (no CSRF token!) settles payment & deducts stock
        $merchantCode = config('services.duitku.merchant_code');
        $apiKey = config('services.duitku.api_key');
        $amount = (int) round((float) $parentOrder->grand_total);
        $signature = md5($merchantCode . $amount . $parentOrder->invoice_number . $apiKey);

        $this->postJson('/api/duitku/callback', [
            'merchantCode' => $merchantCode,
            'amount' => (string) $amount,
            'merchantOrderId' => $parentOrder->invoice_number,
            'resultCode' => '00',
            'signature' => $signature,
        ])->assertOk();

        $this->assertEquals('paid', $parentOrder->fresh()->payment_status);
        $this->assertEquals($initialGuciStock - 1, $guci->fresh()->stock);
        $this->assertEquals($initialPotStock - 2, $pot->fresh()->stock);

        $subBudi = $parentOrder->subOrders->firstWhere('store_id', $guci->store_id);
        $subMelati = $parentOrder->subOrders->firstWhere('store_id', $pot->store_id);
        $this->assertEquals('paid_waiting_seller', $subBudi->fresh()->status);

        // Commission 5% ONLY on subtotal_product
        $expectedFeeBudi = round((float) $subBudi->subtotal_product * 0.05);
        $this->assertEquals($expectedFeeBudi, (float) $subBudi->platform_fee_amount);
        $this->assertEquals((float) $subBudi->subtotal_product - $expectedFeeBudi, (float) $subBudi->net_seller_amount);

        // 4. Seller accepts & delivers to warehouse
        $this->actingAs($budi)->post(route('seller.orders.accept', $subBudi))->assertRedirect();
        $this->assertEquals('in_production', $subBudi->fresh()->status);

        $this->actingAs($budi)->post(route('seller.orders.deliver', $subBudi))->assertRedirect();
        $this->assertEquals('at_warehouse_packing', $subBudi->fresh()->status);

        // 5. Warehouse staff uploads QC photo & ships with tracking number
        $qcPhoto = UploadedFile::fake()->image('qc.jpg');
        $this->actingAs($warehouse)->post(route('warehouse.qc.ship', $subBudi), [
            'tracking_number' => 'JNE-KD-123456',
            'qc_photo' => $qcPhoto,
        ])->assertRedirect();

        $subBudi->refresh();
        $this->assertEquals('shipped', $subBudi->status);
        $this->assertEquals('JNE-KD-123456', $subBudi->tracking_number);
        $this->assertNotNull($subBudi->warehouse_qc_photo_url);

        // 6. Buyer confirms received -> ready_to_payout
        $this->actingAs($buyer)->post(route('buyer.orders.confirm', $subBudi))->assertRedirect();
        $subBudi->refresh();
        $this->assertEquals('completed', $subBudi->status);
        $this->assertEquals('ready_to_payout', $subBudi->payout_status);

        // 7. Admin BUMDes processes manual payout with proof
        $proof = UploadedFile::fake()->image('transfer.jpg');
        $this->actingAs($admin)->post(route('admin.payouts.process', $subBudi), [
            'payout_proof' => $proof,
        ])->assertRedirect();

        $subBudi->refresh();
        $this->assertEquals('paid_out', $subBudi->payout_status);
        $this->assertNotNull($subBudi->payout_proof_url);

        // 8. Buyer posts a review
        $orderItem = $subBudi->items()->firstOrFail();
        $this->actingAs($buyer)->post(route('buyer.orders.review', $orderItem), [
            'rating' => 5,
            'comment' => 'Guci utuh sempurna, peti kayunya sangat kokoh!',
        ])->assertRedirect();

        $this->assertDatabaseHas('reviews', [
            'order_item_id' => $orderItem->id,
            'rating' => 5,
        ]);

        // Keep $melati used cleanly for dispute test below
        $this->assertEquals('paid_waiting_seller', $subMelati->fresh()->status);
    }

    public function test_store_operator_mode_and_bank_account_lock(): void
    {
        $warehouseOperator = User::where('email', 'gudang@kriyadesa.test')->firstOrFail();
        $lapakBudi = Store::where('slug', 'lapak-pak-budi')->firstOrFail();
        $originalBank = $lapakBudi->bank_account_number;

        // Operator can view Seller Center and sees Mode Operator BUMDes banner
        $this->actingAs($warehouseOperator)
            ->get('/seller')
            ->assertOk()
            ->assertSee('Mode Operator BUMDes');

        // Operator tries to tamper with bank account fields -> server MUST ignore bank fields
        $this->actingAs($warehouseOperator)
            ->post('/seller/settings', [
                'name' => 'Lapak Pak Budi',
                'hamlet_address' => $lapakBudi->hamlet_address,
                'craftsman_bio' => 'Bio diperbarui oleh operator.',
                'bank_name' => 'MANDIRI',
                'bank_account_number' => '9999999999',
                'bank_account_holder' => 'Hacker',
            ])->assertRedirect();

        $lapakBudi->refresh();
        $this->assertEquals('Bio diperbarui oleh operator.', $lapakBudi->craftsman_bio);
        $this->assertEquals($originalBank, $lapakBudi->bank_account_number);
        $this->assertEquals('BRI', $lapakBudi->bank_name);
    }

    public function test_dispute_with_unboxing_video_and_admin_resolution(): void
    {
        $buyer = User::where('email', 'pembeli@kriyadesa.test')->firstOrFail();
        $budi = User::where('email', 'budi@kriyadesa.test')->firstOrFail();
        $warehouse = User::where('email', 'gudang@kriyadesa.test')->firstOrFail();
        $admin = User::where('email', 'admin@kriyadesa.test')->firstOrFail();

        $kendi = Product::where('slug', 'kendi-air-minum-tradisional-leher-panjang')->firstOrFail();
        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $kendi->id,
            'quantity' => 1,
            'use_wooden_crate' => true,
        ]);

        $address = $buyer->addresses()->firstOrFail();
        $this->actingAs($buyer)->post('/checkout', ['address_id' => $address->id]);
        $parentOrder = ParentOrder::latest('id')->firstOrFail();

        // Simulate local callback
        $this->actingAs($buyer)->post(route('payment.simulate', $parentOrder->invoice_number))
            ->assertRedirect(route('buyer.orders.index'));

        $subOrder = $parentOrder->subOrders()->firstOrFail();
        $this->actingAs($budi)->post(route('seller.orders.accept', $subOrder));
        $this->actingAs($budi)->post(route('seller.orders.deliver', $subOrder));
        $this->actingAs($warehouse)->post(route('warehouse.qc.ship', $subOrder), [
            'tracking_number' => 'JNE-KD-999',
            'qc_photo' => UploadedFile::fake()->image('qc_kendi.jpg'),
        ]);

        // Buyer submits dispute with unboxing video
        $video = UploadedFile::fake()->create('unboxing.mp4', 500, 'video/mp4');
        $this->actingAs($buyer)->post(route('buyer.orders.dispute', $subOrder), [
            'reason' => 'Kendi retak pada bagian leher saat dibuka dari peti.',
            'unboxing_video' => $video,
        ])->assertRedirect();

        $subOrder->refresh();
        $this->assertEquals('disputed', $subOrder->status);
        $this->assertEquals('held', $subOrder->payout_status);

        $dispute = Dispute::where('sub_order_id', $subOrder->id)->firstOrFail();

        // Admin views side-by-side comparison and resolves with full_refund
        $this->actingAs($admin)->get(route('admin.disputes.show', $dispute))->assertOk();
        $this->actingAs($admin)->post(route('admin.disputes.resolve', $dispute), [
            'resolution_type' => 'full_refund',
            'admin_notes' => 'Terbukti pecah pada video unboxing, dana dikembalikan penuh ke pembeli.',
        ])->assertRedirect();

        $subOrder->refresh();
        $dispute->refresh();
        $this->assertEquals('resolved', $dispute->status);
        $this->assertEquals('cancelled', $subOrder->status);
        $this->assertEquals('refunded', $subOrder->payout_status);
    }

    public function test_rbac_blocks_unauthorized_roles(): void
    {
        $buyer = User::where('email', 'pembeli@kriyadesa.test')->firstOrFail();

        $this->actingAs($buyer)->get('/seller')->assertForbidden();
        $this->actingAs($buyer)->get('/warehouse/qc')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/payouts')->assertForbidden();
        $this->actingAs($buyer)->get('/admin/stores')->assertForbidden();
    }

    public function test_duitku_callback_accepts_hmac_sha256_and_manual_status_check_settles_order(): void
    {
        $buyer = User::where('email', 'pembeli@kriyadesa.test')->firstOrFail();
        $kendi = Product::where('slug', 'guci-terakota-ukir-klasik-60cm')->firstOrFail();

        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $kendi->id,
            'quantity' => 1,
            'use_wooden_crate' => false,
        ]);

        $address = $buyer->addresses()->firstOrFail();
        $this->actingAs($buyer)->post('/checkout', ['address_id' => $address->id]);
        $parentOrder = ParentOrder::with('payment')->latest('id')->firstOrFail();

        $merchantCode = 'DS39459';
        $apiKey = 'sandbox_secret_key_test';
        config()->set('services.duitku.merchant_code', $merchantCode);
        config()->set('services.duitku.api_key', $apiKey);
        config()->set('services.duitku.env', 'sandbox');

        // 1. Test HMAC-SHA256 V1 callback verification
        $amount = (int) round((float) $parentOrder->grand_total);
        $hmacV1 = hash_hmac('sha256', $merchantCode . $amount . $parentOrder->invoice_number, $apiKey);

        $this->postJson('/api/duitku/callback', [
            'merchantCode' => $merchantCode,
            'amount' => (string) $amount,
            'merchantOrderId' => $parentOrder->invoice_number,
            'resultCode' => '00',
            'signature' => $hmacV1,
        ])->assertOk();

        $this->assertEquals('paid', $parentOrder->fresh()->payment_status);

        // 2. Test manual checkStatus syncing from Duitku transactionStatus API
        CartItem::create([
            'user_id' => $buyer->id,
            'product_id' => $kendi->id,
            'quantity' => 1,
            'use_wooden_crate' => false,
        ]);
        $this->actingAs($buyer)->post('/checkout', ['address_id' => $address->id]);
        $secondOrder = ParentOrder::with('payment')->latest('id')->firstOrFail();
        $secondOrder->payment->update(['duitku_reference' => 'DS39459TESTREF']);

        Http::fake([
            'https://sandbox.duitku.com/webapi/api/merchant/transactionStatus' => Http::response([
                'merchantOrderId' => $secondOrder->invoice_number,
                'reference' => 'DS39459TESTREF',
                'amount' => (string) (int) round((float) $secondOrder->grand_total),
                'fee' => '0.00',
                'statusCode' => '00',
                'statusMessage' => 'SUCCESS',
            ], 200),
        ]);

        $this->actingAs($buyer)
            ->post(route('payment.check', $secondOrder->invoice_number))
            ->assertRedirect(route('buyer.orders.index'));

        $this->assertEquals('paid', $secondOrder->fresh()->payment_status);
    }
}
