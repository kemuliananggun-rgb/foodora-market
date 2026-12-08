<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'value',
        'max_discount',
        'min_purchase',
        'quota',
        'used_count',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected $casts = [
        'value' => 'integer',
        'max_discount' => 'integer',
        'min_purchase' => 'integer',
        'quota' => 'integer',
        'used_count' => 'integer',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'is_active' => 'boolean',
    ];

    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('starts_at')->orWhere('starts_at', '<=', now());
            })
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now());
            })
            ->where(function ($q) {
                $q->whereNull('quota')->orWhereColumn('used_count', '<', 'quota');
            });
    }

    public function isAvailableFor(int $subtotal): bool
    {
        if (!$this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return false;
        }

        return $subtotal >= $this->min_purchase;
    }

    public function calculateDiscount(int $subtotal, int $shippingCost = 0): int
    {
        if (!$this->isAvailableFor($subtotal)) {
            return 0;
        }

        if ($this->type === 'free_shipping') {
            $cap = $this->value > 0 ? $this->value : $shippingCost;

            return (int) min($cap, $shippingCost);
        }

        if ($this->type === 'percent') {
            $discount = (int) floor($subtotal * ($this->value / 100));

            if ($this->max_discount !== null) {
                $discount = min($discount, $this->max_discount);
            }

            return (int) min($discount, $subtotal);
        }

        return (int) min($this->value, $subtotal);
    }

    public function getSummaryLabelAttribute(): string
    {
        if ($this->type === 'free_shipping') {
            return $this->value > 0
                ? 'Potongan ongkir hingga Rp' . number_format($this->value, 0, ',', '.')
                : 'Gratis ongkos kirim';
        }

        if ($this->type === 'percent') {
            $text = 'Diskon ' . $this->value . '%';
            if ($this->max_discount) {
                $text .= ' maks. Rp' . number_format($this->max_discount, 0, ',', '.');
            }

            return $text;
        }

        return 'Potongan Rp' . number_format($this->value, 0, ',', '.');
    }
}
