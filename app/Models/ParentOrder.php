<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class ParentOrder extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'buyer_id',
        'shipping_address_snapshot',
        'total_product_amount',
        'total_shipping_amount',
        'total_packing_amount',
        'grand_total',
        'payment_status',
    ];

    protected function casts(): array
    {
        return [
            'shipping_address_snapshot' => 'array',
            'total_product_amount' => 'decimal:2',
            'total_shipping_amount' => 'decimal:2',
            'total_packing_amount' => 'decimal:2',
            'grand_total' => 'decimal:2',
        ];
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'buyer_id');
    }

    public function subOrders(): HasMany
    {
        return $this->hasMany(SubOrder::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }
}
