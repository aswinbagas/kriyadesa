<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar_url',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    public function ownedStore(): HasOne
    {
        return $this->hasOne(Store::class, 'owner_user_id');
    }

    public function storeOperators(): HasMany
    {
        return $this->hasMany(StoreOperator::class, 'operator_user_id');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function parentOrders(): HasMany
    {
        return $this->hasMany(ParentOrder::class, 'buyer_id');
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class, 'buyer_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'buyer_id');
    }

    public function isBuyer(): bool
    {
        return $this->role === 'buyer';
    }

    public function isSeller(): bool
    {
        return $this->role === 'seller';
    }

    public function isWarehouseStaff(): bool
    {
        return $this->role === 'warehouse_staff';
    }

    public function isAdminBumdes(): bool
    {
        return $this->role === 'admin_bumdes';
    }

    public function accessibleStores()
    {
        if ($this->role === 'seller') {
            return Store::where('owner_user_id', $this->id)->get();
        }

        if (in_array($this->role, ['admin_bumdes', 'warehouse_staff'], true)) {
            $storeIds = $this->storeOperators()->pluck('store_id');
            return Store::whereIn('id', $storeIds)->get();
        }

        return collect();
    }
}
