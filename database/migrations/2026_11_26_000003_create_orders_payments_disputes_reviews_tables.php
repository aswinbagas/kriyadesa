<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_orders', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 50)->unique();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->json('shipping_address_snapshot');
            $table->decimal('total_product_amount', 12, 2);
            $table->decimal('total_shipping_amount', 12, 2);
            $table->decimal('total_packing_amount', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->enum('payment_status', ['unpaid', 'paid', 'expired', 'failed'])->default('unpaid');
            $table->timestamps();
        });

        Schema::create('sub_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_order_id')->constrained('parent_orders')->cascadeOnDelete();
            $table->foreignId('store_id')->constrained('stores')->restrictOnDelete();
            $table->string('sub_order_number', 50)->unique();
            $table->decimal('subtotal_product', 12, 2);
            $table->string('shipping_courier', 50);
            $table->string('shipping_service', 50);
            $table->decimal('shipping_cost', 12, 2);
            $table->decimal('wooden_crate_cost', 12, 2)->default(0);
            $table->decimal('platform_fee_percent', 5, 2);
            $table->decimal('platform_fee_amount', 12, 2);
            $table->decimal('net_seller_amount', 12, 2);
            $table->enum('status', [
                'unpaid',
                'paid_waiting_seller',
                'in_production',
                'at_warehouse_packing',
                'shipped',
                'disputed',
                'completed',
                'cancelled',
            ])->default('unpaid');
            $table->string('tracking_number', 100)->nullable();
            $table->string('warehouse_qc_photo_url', 255)->nullable();
            $table->foreignId('warehouse_staff_id')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('shipped_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->enum('payout_status', ['held', 'ready_to_payout', 'paid_out', 'refunded'])->default('held');
            $table->string('payout_proof_url', 255)->nullable();
            $table->dateTime('paid_out_at')->nullable();
            $table->foreignId('paid_out_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->constrained('sub_orders')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->string('product_name_snapshot', 160);
            $table->decimal('unit_price_snapshot', 12, 2);
            $table->integer('quantity');
            $table->boolean('use_wooden_crate');
            $table->integer('crate_count_snapshot')->default(0);
            $table->decimal('wooden_crate_fee_snapshot', 12, 2)->default(0);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_order_id')->constrained('parent_orders')->cascadeOnDelete();
            $table->string('merchant_order_id', 50)->unique();
            $table->string('duitku_reference', 100)->nullable();
            $table->string('payment_method', 20)->default('SP');
            $table->decimal('amount', 12, 2);
            $table->text('qr_string')->nullable();
            $table->string('result_code', 10)->nullable();
            $table->string('callback_signature', 255)->nullable();
            $table->json('raw_callback_payload')->nullable();
            $table->dateTime('expires_at');
            $table->dateTime('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('disputes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sub_order_id')->unique()->constrained('sub_orders')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->text('reason');
            $table->string('unboxing_video_url', 255);
            $table->enum('resolution_type', ['full_refund', 'partial_refund', 'replacement', 'rejected'])->nullable();
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->enum('status', ['open', 'under_review', 'resolved'])->default('open');
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->unique()->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->tinyInteger('rating');
            $table->text('comment')->nullable();
            $table->string('photo_url', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('disputes');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('sub_orders');
        Schema::dropIfExists('parent_orders');
    }
};
