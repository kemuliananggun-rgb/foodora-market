<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    use HasFactory;

    protected $table = 'products';

    protected $fillable = [
        'shop_id',
        'category_id',
        'name',
        'slug',
        'description',
        'price',
        'stock',
        'min_stock',
        'weight',
        'weight_unit',
        'image',
        'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'stock' => 'integer',
        'min_stock' => 'integer',
        'weight' => 'integer',
        'is_active' => 'boolean',
    ];

    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class, 'shop_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'category_id');
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class, 'product_id');
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'product_id');
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class, 'product_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Foto Tambahan
    |--------------------------------------------------------------------------
    */

    public function additionalImages(): HasMany
    {
        return $this->hasMany(ProductImage::class, 'product_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /*
    |--------------------------------------------------------------------------
    | Seluruh Foto Produk
    |--------------------------------------------------------------------------
    */

    public function getAllImagesAttribute(): array
    {
        $images = [];

        if ($this->image) {
            $images[] = $this->image;
        }

        foreach ($this->additionalImages as $photo) {
            if ($photo->image_path) {
                $images[] = $photo->image_path;
            }
        }

        return array_slice($images, 0, 6);
    }

    public function getImageCountAttribute(): int
    {
        return count($this->all_images);
    }

    /*
    |--------------------------------------------------------------------------
    | Rating
    |--------------------------------------------------------------------------
    */

    public function averageRating(): float
    {
        return (float) ($this->reviews()->avg('rating') ?? 0);
    }

    public function totalReviews(): int
    {
        return $this->reviews()->count();
    }

    public function ratingCount(int $rating): int
    {
        if ($rating < 1 || $rating > 5) {
            return 0;
        }

        return $this->reviews()
            ->where('rating', $rating)
            ->count();
    }

    /**
     * Scope untuk memuat agregat jumlah terjual & rata-rata rating secara efisien.
     */
    public function scopeWithCatalogMetrics($query)
    {
        return $query
            ->withAvg('reviews', 'rating')
            ->withCount('reviews')
            ->withSum([
                'orderItems as sold_count' => function ($q) {
                    $q->whereHas('shopOrder', function ($so) {
                        $so->where('status', '!=', 'cancelled')
                            ->whereHas('order', function ($o) {
                                $o->where('payment_status', 'paid')
                                    ->orWhere('payment_method', 'cod');
                            });
                    });
                },
            ], 'quantity');
    }

    public function getSoldTotalAttribute(): int
    {
        if (array_key_exists('sold_count', $this->attributes)) {
            return (int) ($this->attributes['sold_count'] ?? 0);
        }

        return (int) $this->orderItems()
            ->whereHas('shopOrder', function ($so) {
                $so->where('status', '!=', 'cancelled')
                    ->whereHas('order', function ($o) {
                        $o->where('payment_status', 'paid')
                            ->orWhere('payment_method', 'cod');
                    });
            })
            ->sum('quantity');
    }
}
