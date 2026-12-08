<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\PayoutRequest;
use App\Models\Shop;
use App\Models\ShopOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class FinanceController extends Controller
{
    private function getSellerShop(): Shop
    {
        $shop = Auth::user()?->shop;
        abort_unless($shop, 403, 'Akun Anda belum memiliki toko.');

        return $shop;
    }

    public function index()
    {
        $shop = $this->getSellerShop();

        $availableBalance = (int) ($shop->balance ?? 0);

        $pendingPayoutAmount = Schema::hasTable('payout_requests')
            ? (int) PayoutRequest::where('shop_id', $shop->id)->where('status', 'pending')->sum('amount')
            : 0;

        $withdrawableBalance = max(0, $availableBalance - $pendingPayoutAmount);

        $hasBankAccount = filled($shop->bank_name) && filled($shop->account_number) && filled($shop->account_holder);

        $totalGrossSales = (int) ShopOrder::where('shop_id', $shop->id)
            ->whereIn('status', ['delivered', 'completed'])
            ->sum('subtotal');

        $totalCommissionPaid = Schema::hasColumn('shop_orders', 'commission_amount')
            ? (int) ShopOrder::where('shop_id', $shop->id)
                ->whereIn('status', ['delivered', 'completed'])
                ->sum('commission_amount')
            : 0;

        $settledOrders = ShopOrder::with('order')
            ->where('shop_id', $shop->id)
            ->whereIn('status', ['delivered', 'completed'])
            ->latest()
            ->paginate(10, ['*'], 'income_page')
            ->withQueryString();

        $payoutHistory = Schema::hasTable('payout_requests')
            ? PayoutRequest::where('shop_id', $shop->id)
                ->latest()
                ->paginate(8, ['*'], 'payout_page')
                ->withQueryString()
            : collect();

        return view('vendor.finance.index', compact(
            'shop',
            'availableBalance',
            'pendingPayoutAmount',
            'withdrawableBalance',
            'hasBankAccount',
            'totalGrossSales',
            'totalCommissionPaid',
            'settledOrders',
            'payoutHistory'
        ));
    }

    public function requestPayout(Request $request)
    {
        $shop = $this->getSellerShop();

        if (!filled($shop->bank_name) || !filled($shop->account_number) || !filled($shop->account_holder)) {
            return back()->with('error', 'Silakan lengkapi Rekening Pembayaran Toko terlebih dahulu sebelum mengajukan pencairan dana.');
        }

        $availableBalance = (int) ($shop->balance ?? 0);
        $pendingPayoutAmount = (int) PayoutRequest::where('shop_id', $shop->id)
            ->where('status', 'pending')
            ->sum('amount');

        $maxWithdrawable = max(0, $availableBalance - $pendingPayoutAmount);

        if ($maxWithdrawable < 10000) {
            return back()->with('error', 'Saldo dapat ditarik minimal Rp10.000 (atau sedang ada pengajuan pencairan yang menunggu diproses).');
        }

        $validated = $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:' . $maxWithdrawable],
        ]);

        PayoutRequest::create([
            'shop_id' => $shop->id,
            'user_id' => Auth::id(),
            'amount' => $validated['amount'],
            'bank_name' => $shop->bank_name,
            'account_number' => $shop->account_number,
            'account_name' => $shop->account_holder,
            'status' => 'pending',
        ]);

        return back()->with('success', 'Pengajuan pencairan dana sebesar Rp' . number_format($validated['amount'], 0, ',', '.') . ' ke rekening ' . $shop->bank_name . ' (' . $shop->account_number . ') berhasil dikirim ke Admin.');
    }
}