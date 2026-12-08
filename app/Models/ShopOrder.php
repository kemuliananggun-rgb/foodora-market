<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ShopOrder extends Model
{
    use HasFactory;

    protected $table = 'shop_orders';

    protected $fillable = [
        'order_id',
        'shop_id',
        'sub_invoice',
        'subtotal',
        'shipping_cost',
        'status',
        'courier',
        'tracking_number',
        'commission_rate',
        'commission_amount',
        'seller_earnings',
        'commission_settled_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'commission_rate' => 'float',
        'commission_amount' => 'integer',
        'seller_earnings' => 'integer',
        'commission_settled_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi Pesanan Utama
    |--------------------------------------------------------------------------
    */

    public function order()
    {
        return $this->belongsTo(
            Order::class,
            'order_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Toko Seller
    |--------------------------------------------------------------------------
    */

    public function shop()
    {
        return $this->belongsTo(
            Shop::class,
            'shop_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Item Pesanan
    |--------------------------------------------------------------------------
    */

    public function items()
    {
        return $this->hasMany(
            OrderItem::class,
            'shop_order_id'
        );
    }

    public function complaints()
    {
        return $this->hasMany(
            OrderComplaint::class,
            'shop_order_id'
        );
    }
}
