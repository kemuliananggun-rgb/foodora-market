<?php

namespace App\Http\Controllers\Vendor;

use App\Http\Controllers\Controller;
use App\Models\Conversation;
use App\Models\OrderComplaint;
use App\Models\Product;
use App\Models\ShopOrder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = Auth::user();
        $shop = $user?->shop;

        abort_unless($shop, 403, 'Akun kamu belum memiliki toko.');

        $visitQuery = DB::table('shop_visits')
            ->where('shop_id', $shop->id);
        $todayStart = now()->startOfDay();
        $sevenDaysStart = now()->subDays(6)->startOfDay();
        $currentTime = now();

        $totalShopVisits = (clone $visitQuery)
            ->where('target_type', 'shop')
            ->count();
        $totalProductVisits = (clone $visitQuery)
            ->where('target_type', 'product')
            ->count();
        $todayShopVisits = (clone $visitQuery)
            ->where('target_type', 'shop')
            ->whereBetween('visited_at', [$todayStart, $currentTime])
            ->count();
        $todayProductVisits = (clone $visitQuery)
            ->where('target_type', 'product')
            ->whereBetween('visited_at', [$todayStart, $currentTime])
            ->count();
        $sevenDaysShopVisits = (clone $visitQuery)
            ->where('target_type', 'shop')
            ->whereBetween('visited_at', [$sevenDaysStart, $currentTime])
            ->count();
        $sevenDaysProductVisits = (clone $visitQuery)
            ->where('target_type', 'product')
            ->whereBetween('visited_at', [$sevenDaysStart, $currentTime])
            ->count();

        $totalVisits = $totalShopVisits + $totalProductVisits;
        $todayVisits = $todayShopVisits + $todayProductVisits;
        $sevenDaysVisits = $sevenDaysShopVisits + $sevenDaysProductVisits;

        $shopOrdersQuery = ShopOrder::where('shop_id', $shop->id);
        $paidShopOrdersQuery = (clone $shopOrdersQuery)
            ->whereHas('order', function ($query) {
                $query->where('payment_status', 'paid')
                    ->orWhere('payment_method', 'cod');
            });
        $completedOrdersQuery = (clone $paidShopOrdersQuery)
            ->whereIn('status', ['delivered', 'completed']);

        $totalOrders = (clone $shopOrdersQuery)->count();
        $ordersToProcess = (clone $paidShopOrdersQuery)
            ->whereIn('status', ['pending', 'processing'])
            ->count();
        $ordersInTransit = (clone $paidShopOrdersQuery)
            ->where('status', 'shipped')
            ->count();
        $completedOrders = (clone $paidShopOrdersQuery)
            ->whereIn('status', ['delivered', 'completed'])
            ->count();

        if (Schema::hasColumn('shop_orders', 'seller_earnings')) {
            $netIncome = (int) (clone $completedOrdersQuery)->sum('seller_earnings');
        } else {
            $grossIncome = (int) (clone $completedOrdersQuery)->sum('subtotal');
            $commission = Schema::hasColumn('shop_orders', 'commission_amount')
                ? (int) (clone $completedOrdersQuery)->sum('commission_amount')
                : 0;
            $netIncome = max(0, $grossIncome - $commission);
        }

        $pendingPayoutAmount = Schema::hasTable('payout_requests')
            ? (int) DB::table('payout_requests')
                ->where('shop_id', $shop->id)
                ->where('status', 'pending')
                ->sum('amount')
            : 0;
        $withdrawableBalance = max(
            0,
            (int) ($shop->balance ?? 0) - $pendingPayoutAmount
        );

        $activeProducts = $shop->products()
            ->where('is_active', true)
            ->count();
        $averageRating = round((float) ($shop->reviews()->avg('rating') ?? 0), 1);
        $totalReviews = $shop->reviews()->count();

        $unrepliedChats = Conversation::query()
            ->where('shop_id', $shop->id)
            ->where('type', 'vendor_chat')
            ->whereHas('latestMessage', function ($query) use ($user) {
                $query->where('sender_id', '!=', $user->id);
            })
            ->count();

        $unansweredComplaintsQuery = OrderComplaint::query()
            ->whereHas('shopOrder', function ($query) use ($shop) {
                $query->where('shop_id', $shop->id);
            })
            ->whereIn('status', ['open', 'reviewing']);

        if (Schema::hasColumn('order_complaints', 'seller_responded_at')) {
            $unansweredComplaintsQuery->whereNull('seller_responded_at');
        }

        $unansweredComplaints = $unansweredComplaintsQuery->count();

        $recentOrders = (clone $shopOrdersQuery)
            ->with(['order.user', 'items.product'])
            ->latest()
            ->take(5)
            ->get();

        $productViewCounts = DB::table('shop_visits')
            ->select('target_id')
            ->selectRaw('COUNT(*) AS views_count')
            ->where('shop_id', $shop->id)
            ->where('target_type', 'product')
            ->groupBy('target_id');

        $popularProducts = Product::query()
            ->leftJoinSub($productViewCounts, 'product_views', function ($join) {
                $join->on('products.id', '=', 'product_views.target_id');
            })
            ->select('products.*')
            ->selectRaw('COALESCE(product_views.views_count, 0) AS views_count')
            ->where('products.shop_id', $shop->id)
            ->withCatalogMetrics()
            ->orderByDesc('views_count')
            ->orderByDesc('sold_count')
            ->orderBy('products.name')
            ->limit(5)
            ->get();

        return view('vendor.dashboard', compact(
            'shop',
            'totalShopVisits',
            'totalProductVisits',
            'totalVisits',
            'todayShopVisits',
            'todayProductVisits',
            'todayVisits',
            'sevenDaysShopVisits',
            'sevenDaysProductVisits',
            'sevenDaysVisits',
            'totalOrders',
            'ordersToProcess',
            'ordersInTransit',
            'completedOrders',
            'netIncome',
            'withdrawableBalance',
            'activeProducts',
            'averageRating',
            'totalReviews',
            'unrepliedChats',
            'unansweredComplaints',
            'recentOrders',
            'popularProducts'
        ));
    }
}
