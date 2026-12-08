<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property int $user_id
 * @property string $invoice_number
 * @property string $recipient_name
 * @property string $recipient_phone
 * @property string|null $shipping_province
 * @property string $shipping_city
 * @property string|null $shipping_district
 * @property string|null $shipping_village
 * @property string|null $shipping_postal_code
 * @property string $shipping_address
 * @property string|null $latitude
 * @property string|null $longitude
 * @property string $total_price
 * @property string $shipping_cost
 * @property string $grand_total
 * @property string $payment_method
 * @property string|null $payment_channel
 * @property string|null $payment_va_number
 * @property string|null $payment_deeplink
 * @property string|null $payment_qr_url
 * @property string|null $snap_token
 * @property string $payment_status
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 * @property-read string $payment_method_label
 * @property-read string $payment_status_label
 * @property-read int $total_items
 * @property-read int $total_shops
 */
class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    protected $fillable = [
        'user_id',
        'invoice_number',

        // Informasi penerima
        'recipient_name',
        'recipient_phone',

        // Alamat pengiriman
        'shipping_province',
        'shipping_city',
        'shipping_district',
        'shipping_village',
        'shipping_postal_code',
        'shipping_address',
        'latitude',
        'longitude',

        // Total pembayaran
        'total_price',
        'shipping_cost',
        'grand_total',
        'voucher_id',
        'voucher_code',
        'discount_amount',
        'service_fee',

        // Informasi pembayaran
        'payment_method',
        'payment_channel',
        'payment_va_number',
        'payment_deeplink',
        'payment_qr_url',
        'snap_token',
        'payment_status',
        'payment_expires_at',
        'stock_restored_at',
    ];

    protected $casts = [
        'total_price' => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'discount_amount' => 'integer',
        'service_fee' => 'integer',
        'latitude' => 'decimal:8',
        'longitude' => 'decimal:8',
        'payment_expires_at' => 'datetime',
        'stock_restored_at' => 'datetime',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relasi Pelanggan
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class, 'voucher_id');
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(OrderComplaint::class, 'order_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Pesanan Toko
    |--------------------------------------------------------------------------
    */

    public function shopOrders(): HasMany
    {
        return $this->hasMany(
            ShopOrder::class,
            'order_id',
            'id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Relasi Item Pesanan
    |--------------------------------------------------------------------------
    */

    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(
            OrderItem::class,
            ShopOrder::class,
            'order_id',
            'shop_order_id',
            'id',
            'id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scope Pelanggan
    |--------------------------------------------------------------------------
    */

    public function scopeForCustomer($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /*
    |--------------------------------------------------------------------------
    | Scope Pembayaran Berhasil
    |--------------------------------------------------------------------------
    */

    public function scopePaid($query)
    {
        return $query->where('payment_status', 'paid');
    }

    /*
    |--------------------------------------------------------------------------
    | Status Pembayaran
    |--------------------------------------------------------------------------
    */

    public function isPaid(): bool
    {
        return $this->payment_status === 'paid';
    }

    public function isCod(): bool
    {
        return $this->payment_method === 'cod';
    }

    public function isUnpaid(): bool
    {
        return in_array(
            $this->payment_status,
            ['unpaid', 'pending'],
            true
        ) && !$this->isCod();
    }

    public function isPaymentPending(): bool
    {
        return $this->payment_status === 'pending';
    }

    public function isPaymentFailed(): bool
    {
        return in_array(
            $this->payment_status,
            ['failed', 'expire', 'cancel', 'deny'],
            true
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Label Metode Pembayaran
    |--------------------------------------------------------------------------
    */

    public function getPaymentMethodLabelAttribute(): string
    {
        if ($this->isCod()) {
            return 'Bayar di Tempat (COD)';
        }

        return match ($this->payment_channel) {
            'dana' => 'DANA',
            'gopay' => 'GoPay',
            'ovo' => 'OVO',
            'bca' => 'Virtual Account BCA',
            'bri' => 'Virtual Account BRI',
            'bni' => 'Virtual Account BNI',
            'qris' => 'QRIS',
            'credit_card' => 'Kartu Kredit / Debit',
            'bank_transfer' => 'Transfer Bank',
            default => $this->payment_method === 'midtrans'
                ? 'Midtrans Online'
                : 'Pembayaran Online',
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Label Status Pembayaran
    |--------------------------------------------------------------------------
    */

    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Sudah Dibayar',
            'unpaid' => 'Belum Dibayar',
            'pending' => 'Menunggu Pembayaran',
            'failed' => 'Pembayaran Gagal',
            'expire' => 'Pembayaran Kedaluwarsa',
            'cancel' => 'Pembayaran Dibatalkan',
            'deny' => 'Pembayaran Ditolak',
            default => ucfirst(
                str_replace(
                    '_',
                    ' ',
                    $this->payment_status ?? 'Belum Diketahui'
                )
            ),
        };
    }

    /*
    |--------------------------------------------------------------------------
    | Jumlah Item
    |--------------------------------------------------------------------------
    */

    public function getTotalItemsAttribute(): int
    {
        return (int) $this->items()->sum('quantity');
    }

    /*
    |--------------------------------------------------------------------------
    | Jumlah Toko
    |--------------------------------------------------------------------------
    */

    public function getTotalShopsAttribute(): int
    {
        return $this->shopOrders()->count();
    }
}
