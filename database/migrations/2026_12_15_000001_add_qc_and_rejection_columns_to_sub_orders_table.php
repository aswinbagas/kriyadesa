<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->text('qc_rejection_reason')->nullable()->after('warehouse_staff_id');
            $table->dateTime('qc_rejected_at')->nullable()->after('qc_rejection_reason');
            $table->foreignId('qc_rejected_by')->nullable()->after('qc_rejected_at')->constrained('users')->nullOnDelete();
            $table->text('warehouse_return_reason')->nullable()->after('qc_rejected_by');
            $table->text('cancellation_reason')->nullable()->after('warehouse_return_reason');
        });
    }

    public function down(): void
    {
        Schema::table('sub_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('qc_rejected_by');
            $table->dropColumn([
                'qc_rejection_reason',
                'qc_rejected_at',
                'warehouse_return_reason',
                'cancellation_reason',
            ]);
        });
    }
};
