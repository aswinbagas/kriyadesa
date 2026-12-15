<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'parent_order_id',
        'store_id',
        'sub_order_number',
        'subtotal_product',
        'shipping_courier',
        'shipping_service',
        'shipping_cost',
        'wooden_crate_cost',
        'platform_fee_percent',
        'platform_fee_amount',
        'net_seller_amount',
        'status',
        'tracking_number',
        'warehouse_qc_photo_url',
        'warehouse_staff_id',
        'qc_rejection_reason',
        'qc_rejected_at',
        'qc_rejected_by',
        'warehouse_return_reason',
        'cancellation_reason',
        'shipped_at',
        'completed_at',
        'payout_status',
        'payout_proof_url',
        'paid_out_at',
        'paid_out_by',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_product' => 'decimal:2',
            'shipping_cost' => 'decimal:2',
            'wooden_crate_cost' => 'decimal:2',
            'platform_fee_percent' => 'decimal:2',
            'platform_fee_amount' => 'decimal:2',
            'net_seller_amount' => 'decimal:2',
            'shipped_at' => 'datetime',
            'qc_rejected_at' => 'datetime',
            'completed_at' => 'datetime',
            'paid_out_at' => 'datetime',
        ];
    }

    public function parentOrder(): BelongsTo
    {
        return $this->belongsTo(ParentOrder::class);
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function warehouseStaff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'warehouse_staff_id');
    }

    public function qcRejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'qc_rejected_by');
    }

    public function paidOutBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'paid_out_by');
    }

    public function dispute(): HasOne
    {
        return $this->hasOne(Dispute::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'unpaid' => 'Menunggu Pembayaran',
            'paid_waiting_seller' => 'Menunggu Konfirmasi Pengrajin',
            'in_production' => 'Disiapkan / Diproduksi Pengrajin',
            'at_warehouse_packing' => 'QC & Packing Kayu Gudang BUMDes',
            'shipped' => 'Dalam Pengiriman',
            'disputed' => 'Dikomplain (Dalam Peninjauan)',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
            default => $this->status,
        };
    }

    public function getPayoutStatusLabelAttribute(): string
    {
        return match ($this->payout_status) {
            'held' => 'Dana Ditahan (Escrow BUMDes)',
            'ready_to_payout' => 'Siap Dicairkan',
            'paid_out' => 'Sudah Dicairkan',
            'refunded' => 'Dikembalikan (Refund)',
            default => $this->payout_status,
        };
    }
}
