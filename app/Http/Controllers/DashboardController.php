<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\Order;
use App\Models\OrderComplaint;
use App\Models\PayoutRequest;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();

        $isAdmin = $user->hasRole('admin');
        $isVendor = $user->hasRole('vendor');

        /*
        |--------------------------------------------------------------------------
        | Redirect Seller
        |--------------------------------------------------------------------------
        */

        if ($isVendor && !$isAdmin && $user->shop) {

            if (\Illuminate\Support\Facades\Route::has('vendor.dashboard')) {
                return redirect()->route('vendor.dashboard');
            }

            return redirect()->route('vendor.products.index');
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard Administrator
        |--------------------------------------------------------------------------
        */

        if ($isAdmin) {

            $totalUsers = User::count();
            $totalShops = Shop::count();
            $totalProducts = Product::count();

            $todayTransactions = Order::whereDate('created_at', Carbon::today())
                ->where(function ($query) {
                    $query->where('payment_status', 'paid')
                          ->orWhere('payment_method', 'cod');
                })
                ->count();

            $todayRevenue = (int) Order::whereDate('created_at', Carbon::today())
                ->where(function ($query) {
                    $query->where('payment_status', 'paid')
                          ->orWhere('payment_method', 'cod');
                })
                ->sum('grand_total');

            // Grafik batang tren penjualan 7 hari
            $salesChart = collect(range(6, 0))->map(function (int $daysAgo) {
                $date = Carbon::today()->subDays($daysAgo);
                $total = (int) Order::whereDate('created_at', $date)
                    ->where(function ($q) {
                        $q->where('payment_status', 'paid')
                          ->orWhere('payment_method', 'cod');
                    })
                    ->sum('grand_total');

                return [
                    'label' => $date->format('d M'),
                    'total' => $total,
                ];
            });

            $maxChartTotal = max(1, (int) $salesChart->max('total'));

            // Panel Perlu Tindakan
            $pendingVerifications = Shop::where('status', 'pending')
                ->whereNull('suspended_at')
                ->count();

            $pendingPayouts = Schema::hasTable('payout_requests')
                ? PayoutRequest::where('status', 'pending')->count()
                : 0;

            $openComplaints = Schema::hasTable('order_complaints')
                ? OrderComplaint::where('status', 'open')->count()
                : 0;

            // Tabel produk semua toko (search, filter status, paginasi)
            $productSearch = trim((string) $request->input('search', ''));
            $productStatus = (string) $request->input('status', '');

            $allProducts = Product::with(['shop', 'category'])
                ->when($productSearch !== '', function ($q) use ($productSearch) {
                    $q->where(function ($sub) use ($productSearch) {
                        $sub->where('name', 'like', "%{$productSearch}%")
                            ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$productSearch}%"));
                    });
                })
                ->when($productStatus === 'active', fn ($q) => $q->where('is_active', true))
                ->when($productStatus === 'inactive', fn ($q) => $q->where('is_active', false))
                ->latest()
                ->paginate(8)
                ->withQueryString();

            $unreadSupport = Message::whereHas(
                'conversation',
                fn ($query) => $query->where('type', 'admin_support')
            )
                ->where('sender_id', '!=', $user->id)
                ->where('is_read', false)
                ->count();

            return view('dashboard', compact(
                'user',
                'isAdmin',
                'isVendor',
                'totalUsers',
                'totalShops',
                'totalProducts',
                'todayTransactions',
                'todayRevenue',
                'salesChart',
                'maxChartTotal',
                'pendingVerifications',
                'pendingPayouts',
                'openComplaints',
                'allProducts',
                'unreadSupport'
            ));
        }

        /*
        |--------------------------------------------------------------------------
        | Dashboard Pelanggan
        |--------------------------------------------------------------------------
        */

        $validOrdersQuery = $user->orders()
            ->where(function ($query) {

                $query->where('payment_status', 'paid')
                      ->orWhere('payment_method', 'cod');
            });

        $myOrdersCount = (clone $validOrdersQuery)
            ->count();

        $validOrderIds = (clone $validOrdersQuery)
            ->select('orders.id');

        $activeDeliveries = ShopOrder::query()
            ->whereIn('order_id', $validOrderIds)
            ->whereIn('status', [
                'processing',
                'shipped',
            ])
            ->count();

        $myAddressesCount = $user->addresses()
            ->count();

        $recentOrders = (clone $validOrdersQuery)
            ->with('shopOrders')
            ->latest()
            ->take(4)
            ->get();

        /*
        |--------------------------------------------------------------------------
        | Kategori Asli dari Database
        |--------------------------------------------------------------------------
        */

        $categories = Category::orderBy('name')->get();

        /*
        |--------------------------------------------------------------------------
        | Produk Asli Seller
        |--------------------------------------------------------------------------
        */

        $products = $this->foodQuery()
            ->latest('created_at')
            ->orderByDesc('id')
            ->take(12)
            ->get();

        return view('dashboard', compact(
            'user',
            'isAdmin',
            'isVendor',
            'myOrdersCount',
            'activeDeliveries',
            'myAddressesCount',
            'recentOrders',
            'categories',
            'products'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | Query Produk Seller Aktif
    |--------------------------------------------------------------------------
    */

    private function foodQuery()
    {
        return Product::with([
            'shop',
            'category',
            'variants',
            'reviews',
        ])
        ->where('is_active', true)

        ->whereHas('shop', function ($query) {

            $query->where('status', 'active');
        })

        ->whereHas('category');
    }

    /*
    |--------------------------------------------------------------------------
    | Pembaruan Katalog Otomatis
    |--------------------------------------------------------------------------
    */

    public function products(Request $request)
    {
        abort_if(
            Auth::user()->hasRole('admin'),
            403
        );

        $validated = $request->validate([
            'search' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100',
        ]);

        $query = $this->foodQuery();

        $search = trim(
            $validated['search'] ?? ''
        );

        if ($search !== '') {

            $query->where(function ($subQuery) use ($search) {

                $subQuery->where(
                    'name',
                    'like',
                    "%{$search}%"
                )

                ->orWhere(
                    'description',
                    'like',
                    "%{$search}%"
                )

                ->orWhereHas('shop', function ($shopQuery) use ($search) {

                    $shopQuery->where(
                        'name',
                        'like',
                        "%{$search}%"
                    );
                })

                ->orWhereHas('category', function ($categoryQuery) use ($search) {

                    $categoryQuery->where(
                        'name',
                        'like',
                        "%{$search}%"
                    );
                });
            });
        }

        $category = $validated['category'] ?? null;

        if (
            !empty($category)
            && $category !== 'all'
            && $category !== 'semua'
        ) {

            $query->whereHas(
                'category',
                function ($subQuery) use ($category) {

                    $subQuery->where('slug', $category);
                }
            );
        }

        $products = $query
            ->latest('created_at')
            ->orderByDesc('id')
            ->take(12)
            ->get();

        return response()
            ->view(
                'partials.dashboard-products',
                compact('products')
            )
            ->header(
                'Cache-Control',
                'no-store, no-cache, must-revalidate, private'
            );
    }
}