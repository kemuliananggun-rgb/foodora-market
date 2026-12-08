<?php

namespace App\Services;

use App\Models\MarketplaceSetting;
use App\Models\Shop;
use App\Models\ShopOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CommissionService
{
    /**
     * Hitung komisi per pesanan selesai dan tambahkan saldo seller secara idempoten.
     */
    public function settleShopOrder(ShopOrder $shopOrder): void
    {
        if (!Schema::hasColumn('shop_orders', 'commission_settled_at')) {
            return;
        }

        DB::transaction(function () use ($shopOrder): void {
            $locked = ShopOrder::whereKey($shopOrder->id)
                ->lockForUpdate()
                ->first();

            if (!$locked || !is_null($locked->commission_settled_at)) {
                return;
            }

            if (!in_array($locked->status, ['delivered', 'completed'], true)) {
                return;
            }

            $locked->loadMissing('items.product.category');

            $defaultRate = (float) MarketplaceSetting::getValue('default_commission_rate', 5);
            $grossProductSales = (int) round((float) $locked->subtotal);
            $totalCommission = 0;

            foreach ($locked->items as $item) {
                $catRate = $item->product?->category?->commission_rate;
                $rate = is_numeric($catRate) ? (float) $catRate : $defaultRate;
                $itemSubtotal = (int) round((float) $item->subtotal);
                $totalCommission += (int) round($itemSubtotal * ($rate / 100));
            }

            $effectiveRate = $grossProductSales > 0
                ? round(($totalCommission / $grossProductSales) * 100, 2)
                : $defaultRate;

            $sellerEarnings = max(0, $grossProductSales - $totalCommission) + (int) round((float) $locked->shipping_cost);

            $locked->update([
                'commission_rate' => $effectiveRate,
                'commission_amount' => $totalCommission,
                'seller_earnings' => $sellerEarnings,
                'commission_settled_at' => now(),
            ]);

            if ($locked->shop_id && Schema::hasColumn('shops', 'balance')) {
                Shop::whereKey($locked->shop_id)->increment('balance', $sellerEarnings);
            }
        });
    }
}
