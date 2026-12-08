<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderComplaint extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'shop_order_id',
        'user_id',
        'type',
        'reason',
        'description',
        'photo_path',
        'status',
        'resolution_note',
        'seller_note',
        'seller_responded_at',
        'refunded_amount',
        'handled_by',
        'handled_at',
    ];

    protected $casts = [
        'refunded_amount' => 'integer',
        'seller_responded_at' => 'datetime',
        'handled_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function shopOrder(): BelongsTo
    {
        return $this->belongsTo(ShopOrder::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'open' => 'Menunggu Tinjauan',
            'reviewing' => 'Sedang Ditinjau',
            'resolved' => 'Selesai',
            'rejected' => 'Ditolak',
            default => ucfirst($this->status),
        };
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'return' ? 'Pengajuan Retur' : 'Komplain Pesanan';
    }
}
