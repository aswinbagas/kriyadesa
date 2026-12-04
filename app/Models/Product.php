<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $fillable = [
        'store_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'availability_type',
        'preorder_days',
        'finishing_type',
        'weight_gram',
        'length_cm',
        'width_cm',
        'height_cm',
        'requires_wooden_crate',
        'max_items_per_crate',
        'wooden_crate_fee',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'stock' => 'integer',
            'preorder_days' => 'integer',
            'weight_gram' => 'integer',
            'length_cm' => 'integer',
            'width_cm' => 'integer',
            'height_cm' => 'integer',
            'requires_wooden_crate' => 'boolean',
            'max_items_per_crate' => 'integer',
            'wooden_crate_fee' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderByDesc('is_primary')->orderBy('sort_order');
    }

    public function wholesaleTiers(): HasMany
    {
        return $this->hasMany(ProductWholesaleTier::class)->orderBy('min_qty');
    }

    public function cartItems(): HasMany
    {
        return $this->hasMany(CartItem::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    /**
     * Resolve effective unit price based on wholesale tiers.
     */
    public function resolveUnitPrice(int $quantity): float
    {
        $tiers = $this->relationLoaded('wholesaleTiers')
            ? $this->wholesaleTiers
            : $this->wholesaleTiers()->orderByDesc('min_qty')->get();

        $matched = $tiers
            ->sortByDesc('min_qty')
            ->first(function (ProductWholesaleTier $tier) use ($quantity) {
                $meetsMin = $quantity >= $tier->min_qty;
                $meetsMax = is_null($tier->max_qty) || $quantity <= $tier->max_qty;
                return $meetsMin && $meetsMax;
            });

        return $matched ? (float) $matched->unit_price : (float) $this->price;
    }

    public function getPrimaryImageUrlAttribute(): ?string
    {
        $img = $this->relationLoaded('images')
            ? ($this->images->firstWhere('is_primary', true) ?? $this->images->first())
            : $this->images()->first();

        return $img?->image_url;
    }
}
