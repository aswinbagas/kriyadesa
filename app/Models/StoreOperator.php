<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoreOperator extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'operator_user_id',
        'can_manage_products',
        'can_manage_orders',
        'can_chat',
    ];

    protected function casts(): array
    {
        return [
            'can_manage_products' => 'boolean',
            'can_manage_orders' => 'boolean',
            'can_chat' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function operator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'operator_user_id');
    }
}
