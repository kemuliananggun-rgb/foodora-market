<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Models\Shop;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(Request $request): View
    {
        $categories = Category::query()
            ->withCount([
                'products' => function ($query) {
                    $query->where('is_active', true)
                        ->whereHas('shop', function ($shopQuery) {
                            $shopQuery->where('status', 'active')
                                ->whereNull('suspended_at');
                        });
                },
            ])
            ->orderBy('id')
            ->get();

        $query = Product::with([
            'shop',
            'category',
            'variants',
            'additionalImages',
        ])
            ->withCatalogMetrics()
            ->where('is_active', true)
            ->whereHas('shop', function ($shopQuery) {
                $shopQuery->where('status', 'active')
                    ->whereNull('suspended_at');
            });

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());

            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('shop', function ($shopQuery) use ($search) {
                        $shopQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%");
                    })
                    ->orWhereHas('category', function ($categoryQuery) use ($search) {
                        $categoryQuery->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $category = $request->string('category')->toString();

        if ($category !== '' && $category !== 'all' && $category !== 'semua') {
            $query->whereHas('category', function ($q) use ($category) {
                $q->where('slug', $category);
            });
        }

        $activeShop = null;

        if ($request->filled('shop')) {
            $shopSlug = $request->string('shop')->toString();
            $activeShop = Shop::where('slug', $shopSlug)
                ->where('status', 'active')
                ->whereNull('suspended_at')
                ->first();

            $query->whereHas('shop', function ($q) use ($shopSlug) {
                $q->where('slug', $shopSlug);
            });
        }

        $products = $query
            ->latest('created_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $flashSale = null;
        $freeShippingPromo = null;

        if (Schema::hasTable('promotions')) {
            $flashSale = Promotion::active()
                ->where('type', 'flash_sale')
                ->latest('id')
                ->first();

            $freeShippingPromo = Promotion::active()
                ->where('type', 'free_shipping')
                ->latest('id')
                ->first();
        }

        return view('welcome', compact(
            'categories',
            'products',
            'activeShop',
            'flashSale',
            'freeShippingPromo'
        ));
    }

    public function show(Request $request, Product $product): View
    {
        abort_unless(
            $product->is_active,
            404,
            'Produk tidak tersedia.'
        );

        $product->load([
            'shop',
            'category',
            'variants',
            'reviews.user',
            'additionalImages',
        ]);

        abort_unless(
            $product->shop
            && $product->shop->status === 'active'
            && is_null($product->shop->suspended_at),
            404,
            'Toko belum aktif atau belum disetujui admin.'
        );

        $this->recordCatalogVisit($request, $product->shop, 'product', $product);

        $averageRating = round((float) ($product->reviews->avg('rating') ?? 0), 1);
        $totalReviews = $product->reviews->count();
        $soldCount = $product->sold_total;

        $relatedProducts = Product::with(['shop', 'category'])
            ->withCatalogMetrics()
            ->where('is_active', true)
            ->where('id', '!=', $product->id)
            ->where('category_id', $product->category_id)
            ->whereHas('shop', function ($q) {
                $q->where('status', 'active')->whereNull('suspended_at');
            })
            ->latest()
            ->take(4)
            ->get();

        return view('products.show', compact(
            'product',
            'averageRating',
            'totalReviews',
            'soldCount',
            'relatedProducts'
        ));
    }

    public function shop(Request $request, Shop $shop): View
    {
        abort_unless(
            $shop->status === 'active' && is_null($shop->suspended_at),
            404,
            'Toko tidak tersedia.'
        );

        $this->recordCatalogVisit($request, $shop, 'shop');

        $categories = Category::query()
            ->whereHas('products', function ($q) use ($shop) {
                $q->where('shop_id', $shop->id)->where('is_active', true);
            })
            ->orderBy('name')
            ->get();

        $query = $shop->products()
            ->with(['shop', 'category', 'variants', 'additionalImages'])
            ->withCatalogMetrics()
            ->where('is_active', true);

        if ($request->filled('search')) {
            $search = trim($request->string('search')->toString());
            $query->where('name', 'like', "%{$search}%");
        }

        if ($request->filled('category')) {
            $catSlug = $request->string('category')->toString();
            $query->whereHas('category', fn ($q) => $q->where('slug', $catSlug));
        }

        $products = $query
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        $totalShopSold = (int) $shop->products()
            ->withCatalogMetrics()
            ->get()
            ->sum('sold_count');

        return view('shops.show', compact(
            'shop',
            'categories',
            'products',
            'totalShopSold'
        ));
    }

    private function recordCatalogVisit(
        Request $request,
        Shop $shop,
        string $targetType,
        ?Product $product = null
    ): void {
        $targetId = $product?->id ?? $shop->id;
        $sessionKey = "catalog_visit:{$targetType}:{$targetId}";

        if ($request->session()->has($sessionKey)) {
            return;
        }

        DB::table('shop_visits')->insertOrIgnore([
            'shop_id' => $shop->id,
            'product_id' => $product?->id,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'visitor_key' => hash('sha256', $request->session()->getId()),
            'visited_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $request->session()->put($sessionKey, true);
    }
}
