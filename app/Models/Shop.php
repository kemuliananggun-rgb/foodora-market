<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Shop extends Model
{
    use HasFactory;

    /*
    |--------------------------------------------------------------------------
    | Metode Pembayaran Foodora Market
    |--------------------------------------------------------------------------
    */

    public const ALL_PAYMENT_CHANNELS = [
        'dana',
        'gopay',
        'ovo',
        'bca',
        'bri',
        'bni',
        'qris',
        'credit_card',
        'cod',
    ];

    public const PAYOUT_CHANNELS = [
        'dana',
        'gopay',
        'ovo',
        'bca',
        'bri',
        'bni',
    ];

    protected $fillable = [
        'user_id',
        'name',
        'slug',
        'description',
        'logo',
        'banner',
        'city',
        'phone',
        'address',
        'status',
        'payment_channels',
        'payout_accounts',
        'ktp_photo_path',
        'business_doc_path',
        'primary_category_id',
        'verification_note',
        'verified_at',
        'balance',
        'opening_hours',
        'shipping_services',
        'is_open',
    ];

    protected $casts = [
        'payment_channels' => 'array',
        'payout_accounts' => 'encrypted:array',
        'shipping_services' => 'array',
        'suspended_at' => 'datetime',
        'verified_at' => 'datetime',
        'balance' => 'integer',
        'is_open' => 'boolean',
    ];

    protected $hidden = [
        'payout_accounts',
    ];

    /*
    |--------------------------------------------------------------------------
    | Status Toko
    |--------------------------------------------------------------------------
    */

    public function getIsActiveAttribute(): bool
    {
        return $this->status === 'active'
            && is_null($this->suspended_at);
    }

    public function getIsSuspendedAttribute(): bool
    {
        return !is_null($this->suspended_at);
    }

    /*
    |--------------------------------------------------------------------------
    | Metode Pembayaran Aktif
    |--------------------------------------------------------------------------
    */

    public function getEnabledChannelsAttribute(): array
    {
        if (is_null($this->payment_channels)) {

            return self::ALL_PAYMENT_CHANNELS;
        }

        return array_values(
            array_intersect(
                self::ALL_PAYMENT_CHANNELS,
                $this->payment_channels
            )
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Pemilik Toko
    |--------------------------------------------------------------------------
    */

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Produk Seller
    |--------------------------------------------------------------------------
    */

    public function products()
    {
        return $this->hasMany(Product::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Pesanan Seller
    |--------------------------------------------------------------------------
    */

    public function orders()
    {
        return $this->hasManyThrough(
            Order::class,
            ShopOrder::class,
            'shop_id',
            'id',
            'id',
            'order_id'
        )->distinct();
    }

    /*
    |--------------------------------------------------------------------------
    | Pesanan Multivendor
    |--------------------------------------------------------------------------
    */

    public function shopOrders()
    {
        return $this->hasMany(
            ShopOrder::class,
            'shop_id'
        );
    }

    public function primaryCategory()
    {
        return $this->belongsTo(
            Category::class,
            'primary_category_id'
        );
    }

    public function payoutRequests()
    {
        return $this->hasMany(
            PayoutRequest::class,
            'shop_id'
        );
    }

    public function shopPromotions()
    {
        return $this->hasMany(
            ShopPromotion::class,
            'shop_id'
        );
    }

    public function joinedFlashSales()
    {
        return $this->belongsToMany(
            Promotion::class,
            'flash_sale_shops',
            'shop_id',
            'promotion_id'
        )->withPivot('status')->withTimestamps();
    }

    public function reviews()
    {
        return $this->hasManyThrough(
            Review::class,
            Product::class,
            'shop_id',
            'product_id'
        );
    }
}