<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Category;
use App\Models\Courier;
use App\Models\MarketplaceSetting;
use App\Models\Order;
use App\Models\PaymentWebhookLog;
use App\Models\Product;
use App\Models\Shop;
use App\Models\ShopOrder;
use App\Models\User;
use App\Services\AdminActivityLogger;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class MarketplaceController extends Controller
{
    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()?->hasRole('admin'), 403);
    }

    private function ensureCategoryColumns(): void
    {
        if (!Schema::hasColumn('categories', 'icon_path') || !Schema::hasColumn('categories', 'commission_rate')) {
            Schema::table('categories', function (Blueprint $table) {
                if (!Schema::hasColumn('categories', 'icon_path')) {
                    $table->string('icon_path')->nullable();
                }
                if (!Schema::hasColumn('categories', 'commission_rate')) {
                    $table->decimal('commission_rate', 5, 2)->nullable();
                }
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | PENCARIAN GLOBAL ADMIN
    |--------------------------------------------------------------------------
    */

    public function globalSearch(Request $request)
    {
        $this->authorizeAdmin();

        $q = trim((string) $request->input('q', ''));

        $users = collect();
        $shops = collect();
        $products = collect();
        $orders = collect();

        if ($q !== '') {
            $users = User::with('roles')
                ->where(fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%"))
                ->take(8)->get();

            $shops = Shop::with('user')
                ->where(fn ($query) => $query->where('name', 'like', "%{$q}%")->orWhere('city', 'like', "%{$q}%"))
                ->take(8)->get();

            $products = Product::with(['shop', 'category'])
                ->where('name', 'like', "%{$q}%")
                ->take(8)->get();

            $orders = Order::with('user')
                ->where(fn ($query) => $query->where('invoice_number', 'like', "%{$q}%")
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")))
                ->take(8)->get();
        }

        return view('admin.search', compact('q', 'users', 'shops', 'products', 'orders'));
    }

    /*
    |--------------------------------------------------------------------------
    | PENGGUNA & SELLER
    |--------------------------------------------------------------------------
    */

    public function users(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $roleFilter = (string) $request->input('role', '');
        $statusFilter = (string) $request->input('status', '');

        $rows = User::with(['roles', 'shop'])
            ->withCount('orders')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when(in_array($roleFilter, ['customer', 'vendor', 'admin'], true), function ($query) use ($roleFilter) {
                $query->whereHas('roles', fn ($r) => $r->where('name', $roleFilter));
            })
            ->when($statusFilter === 'active', fn ($q) => $q->where('is_blocked', false))
            ->when($statusFilter === 'blocked', fn ($q) => $q->where('is_blocked', true))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $detailUser = null;
        if ($request->filled('detail')) {
            $detailUser = User::with(['roles', 'shop', 'addresses'])
                ->withCount('orders')
                ->find($request->integer('detail'));
        }

        return view('admin.users.index', compact('rows', 'detailUser'));
    }

    public function toggleUserBlock(User $user)
    {
        $this->authorizeAdmin();

        if ((int) $user->id === (int) Auth::id()) {
            return back()->with('error', 'Anda tidak dapat memblokir akun Anda sendiri.');
        }

        $nextBlocked = !$user->is_blocked;
        $user->update([
            'is_blocked' => $nextBlocked,
            'blocked_at' => $nextBlocked ? now() : null,
        ]);

        try {
            AdminActivityLogger::log(
                $nextBlocked ? 'user_blocked' : 'user_unblocked',
                ($nextBlocked ? 'Memblokir akun ' : 'Membuka blokir akun ') . "{$user->name} ({$user->email})",
                $user
            );
        } catch (\Throwable $e) {
        }

        return back()->with(
            'success',
            $nextBlocked ? "Akun {$user->name} berhasil diblokir." : "Blokir akun {$user->name} berhasil dibuka."
        );
    }

    public function destroyUser(User $user)
    {
        $this->authorizeAdmin();

        if ((int) $user->id === (int) Auth::id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Anda tidak dapat menghapus akun yang sedang digunakan.');
        }

        if ($user->hasRole('admin')) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun administrator tidak dapat dihapus.');
        }

        $userName = $user->name;

        try {
            $deletionError = DB::transaction(function () use ($user): ?string {
                $lockedUser = User::whereKey($user->id)->lockForUpdate()->firstOrFail();
                $userId = $lockedUser->id;

                if ((int) $userId === (int) Auth::id()) {
                    return 'Anda tidak dapat menghapus akun yang sedang digunakan.';
                }

                if ($lockedUser->hasRole('admin')) {
                    return 'Akun administrator tidak dapat dihapus.';
                }

                $shop = Shop::where('user_id', $userId)->lockForUpdate()->first();
                $orderIds = Order::where('user_id', $userId)->lockForUpdate()->pluck('id');
                $productIds = $shop
                    ? Product::where('shop_id', $shop->id)->lockForUpdate()->pluck('id')
                    : collect();

                $shopOrders = collect();
                if ($shop || $orderIds->isNotEmpty()) {
                    $shopOrderQuery = ShopOrder::query();

                    if ($shop && $orderIds->isNotEmpty()) {
                        $shopOrderQuery->where(function ($query) use ($shop, $orderIds) {
                            $query->where('shop_id', $shop->id)
                                ->orWhereIn('order_id', $orderIds);
                        });
                    } elseif ($shop) {
                        $shopOrderQuery->where('shop_id', $shop->id);
                    } else {
                        $shopOrderQuery->whereIn('order_id', $orderIds);
                    }

                    $shopOrders = $shopOrderQuery
                        ->lockForUpdate()
                        ->get(['id', 'order_id']);
                }

                $shopOrderIds = $shopOrders->pluck('id');
                $relatedOrderIds = $orderIds
                    ->merge($shopOrders->pluck('order_id'))
                    ->filter()
                    ->unique()
                    ->values();

                $orderItemIds = collect();
                if (Schema::hasTable('order_items') && ($shopOrderIds->isNotEmpty() || $productIds->isNotEmpty())) {
                    $orderItemsQuery = DB::table('order_items')->where(function ($query) use ($shopOrderIds, $productIds) {
                        if ($shopOrderIds->isNotEmpty()) {
                            $query->whereIn('shop_order_id', $shopOrderIds);
                        }
                        if ($productIds->isNotEmpty()) {
                            $query->orWhereIn('product_id', $productIds);
                        }
                    });
                    $orderItemIds = $orderItemsQuery->pluck('id');
                }

                $deleteRelatedRows = static function (string $table, array $relations): void {
                    if (!Schema::hasTable($table)) {
                        return;
                    }

                    $conditions = [];
                    foreach ($relations as $column => $ids) {
                        $ids = collect($ids)->filter()->unique()->values();
                        if ($ids->isNotEmpty() && Schema::hasColumn($table, $column)) {
                            $conditions[$column] = $ids;
                        }
                    }

                    if ($conditions === []) {
                        return;
                    }

                    DB::table($table)->where(function ($query) use ($conditions) {
                        foreach ($conditions as $column => $ids) {
                            $query->orWhereIn($column, $ids);
                        }
                    })->delete();
                };

                $deleteRelatedRows('order_complaints', [
                    'user_id' => [$userId],
                    'shop_order_id' => $shopOrderIds,
                    'order_id' => $orderIds,
                ]);
                $deleteRelatedRows('reviews', [
                    'user_id' => [$userId],
                    'product_id' => $productIds,
                    'order_item_id' => $orderItemIds,
                ]);

                foreach (['payments', 'transactions', 'payment_logs', 'transaction_logs', 'payment_webhook_logs'] as $table) {
                    $deleteRelatedRows($table, [
                        'user_id' => [$userId],
                        'shop_id' => $shop ? [$shop->id] : [],
                        'shop_order_id' => $shopOrderIds,
                        'order_id' => $relatedOrderIds,
                    ]);
                }

                $deleteRelatedRows('payout_requests', [
                    'user_id' => [$userId],
                    'shop_id' => $shop ? [$shop->id] : [],
                ]);
                $deleteRelatedRows('carts', [
                    'user_id' => [$userId],
                    'product_id' => $productIds,
                ]);
                $deleteRelatedRows('user_addresses', [
                    'user_id' => [$userId],
                ]);
                $deleteRelatedRows('sessions', [
                    'user_id' => [$userId],
                ]);
                $deleteRelatedRows('password_reset_tokens', [
                    'email' => [$lockedUser->email],
                ]);

                $conversationIds = collect();
                if (Schema::hasTable('conversations')) {
                    $conversationQuery = DB::table('conversations')->where('user_id', $userId);
                    if ($shop) {
                        $conversationQuery->orWhere('shop_id', $shop->id);
                    }
                    $conversationIds = $conversationQuery->pluck('id');
                }

                $deleteRelatedRows('messages', [
                    'sender_id' => [$userId],
                    'conversation_id' => $conversationIds,
                ]);
                $deleteRelatedRows('conversations', [
                    'user_id' => [$userId],
                    'shop_id' => $shop ? [$shop->id] : [],
                ]);

                if ($shopOrderIds->isNotEmpty()) {
                    DB::table('order_items')->whereIn('shop_order_id', $shopOrderIds)->delete();
                    DB::table('shop_orders')->whereIn('id', $shopOrderIds)->delete();
                }

                if ($orderIds->isNotEmpty()) {
                    DB::table('orders')->whereIn('id', $orderIds)->delete();
                }

                if ($shop) {
                    DB::table('products')->where('shop_id', $shop->id)->delete();
                    $shop->delete();
                }

                $lockedUser->roles()->detach();
                $lockedUser->permissions()->detach();
                $lockedUser->delete();

                return null;
            });
        } catch (QueryException $exception) {
            Log::warning('Penghapusan pengguna gagal karena masih terhubung dengan data database.', [
                'user_id' => $user->id,
                'sql_state' => $exception->getCode(),
            ]);

            return redirect()->route('admin.users.index')
                ->with('error', 'Pengguna tidak dapat dihapus karena masih terhubung dengan data lain. Tidak ada perubahan yang disimpan.');
        }

        if ($deletionError !== null) {
            return redirect()->route('admin.users.index')->with('error', $deletionError);
        }

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$userName} beserta seluruh data dan transaksinya berhasil dihapus.");
    }

    /*
    |--------------------------------------------------------------------------
    | PRODUK
    |--------------------------------------------------------------------------
    */

    public function products(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $rows = Product::with(['shop', 'category'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhereHas('shop', fn ($shop) => $shop->where('name', 'like', "%{$search}%"));
                });
            })
            ->when($status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.products.index', compact('rows'));
    }

    public function toggleProduct(Product $product)
    {
        $this->authorizeAdmin();

        $nextState = !$product->is_active;
        $product->update(['is_active' => $nextState]);

        try {
            AdminActivityLogger::log(
                'product_status_toggled',
                ($nextState ? 'Mengaktifkan produk ' : 'Menonaktifkan produk ') . $product->name,
                $product
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Status produk berhasil diperbarui.');
    }

    /*
    |--------------------------------------------------------------------------
    | KATEGORI
    |--------------------------------------------------------------------------
    */

    public function categories(Request $request)
    {
        $this->authorizeAdmin();
        $this->ensureCategoryColumns();

        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('status', '');

        $rows = Category::query()
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($filter === 'has_products', fn ($q) => $q->has('products'))
            ->when($filter === 'empty', fn ($q) => $q->doesntHave('products'))
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('admin.categories.index', compact('rows'));
    }

    public function storeCategory(Request $request)
    {
        $this->authorizeAdmin();
        $this->ensureCategoryColumns();

        $data = $request->validate([
            'name' => 'required|string|max:100|unique:categories,name',
            'icon_file' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:1024',
            'commission_rate' => 'nullable|numeric|min:0|max:50',
        ]);

        $slug = Str::slug($data['name']);
        $request->merge(['slug' => $slug]);
        $request->validate(['slug' => 'required|unique:categories,slug']);

        $iconPath = null;
        if ($request->hasFile('icon_file')) {
            $iconPath = $request->file('icon_file')->store('categories', 'public');
        }

        $commissionRate = ($request->input('commission_rate') !== null && $request->input('commission_rate') !== '')
            ? (float) $data['commission_rate']
            : null;

        $category = Category::create([
            'name' => $data['name'],
            'slug' => $slug,
            'icon_path' => $iconPath,
            'commission_rate' => $commissionRate,
        ]);

        try {
            AdminActivityLogger::log('category_created', "Menambahkan kategori {$category->name}", $category);
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function updateCategory(Request $request, Category $category)
    {
        $this->authorizeAdmin();
        $this->ensureCategoryColumns();

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('categories', 'name')->ignore($category->id),
            ],
            'commission_rate' => 'nullable|numeric|min:0|max:50',
            'icon_file' => 'nullable|image|mimes:png,jpg,jpeg,webp,svg|max:1024',
        ]);

        $slug = Str::slug($data['name']);
        if (Category::where('slug', $slug)->where('id', '!=', $category->id)->exists()) {
            $slug .= '-' . $category->id;
        }

        $commissionRate = ($request->input('commission_rate') !== null && $request->input('commission_rate') !== '')
            ? (float) $data['commission_rate']
            : null;

        $updateData = [
            'name' => $data['name'],
            'slug' => $slug,
            'commission_rate' => $commissionRate,
            'updated_at' => now(),
        ];

        if ($request->hasFile('icon_file')) {
            if ($category->icon_path && Storage::disk('public')->exists($category->icon_path)) {
                Storage::disk('public')->delete($category->icon_path);
            }
            $updateData['icon_path'] = $request->file('icon_file')->store('categories', 'public');
        }

        DB::table('categories')->where('id', $category->id)->update($updateData);
        $category->refresh();

        try {
            AdminActivityLogger::log('category_updated', "Memperbarui kategori {$category->name}", $category);
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Kategori "' . $category->name . '" berhasil diperbarui (Komisi: ' . ($commissionRate !== null ? $commissionRate . '%' : 'Default') . ').');
    }

    public function destroyCategory(Category $category)
    {
        $this->authorizeAdmin();

        $productsCount = $category->products()->count();
        if ($productsCount > 0) {
            return back()->with('error', "Kategori \"{$category->name}\" tidak dapat dihapus karena masih digunakan oleh {$productsCount} produk.");
        }

        $categoryName = $category->name;
        $iconPath = $category->icon_path;

        if ($iconPath && Storage::disk('public')->exists($iconPath)) {
            Storage::disk('public')->delete($iconPath);
        }

        $category->delete();

        try {
            AdminActivityLogger::log('category_deleted', "Menghapus kategori {$categoryName}");
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Kategori \"{$categoryName}\" berhasil dihapus.");
    }

    /*
    |--------------------------------------------------------------------------
    | PESANAN & PEMBAYARAN (TAB TRANSAKSI + TAB PAYMENT GATEWAY)
    |--------------------------------------------------------------------------
    */

    public function orders(Request $request)
    {
        return $this->ordersAndPayments($request);
    }

    public function payments(Request $request)
    {
        $request->merge(['tab' => $request->input('tab', 'gateway')]);

        return $this->ordersAndPayments($request);
    }

    private function ordersAndPayments(Request $request)
    {
        $this->authorizeAdmin();

        $tab = $request->input('tab', 'transactions');
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $rows = Order::with(['user', 'shopOrders.shop'])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('invoice_number', 'like', "%{$search}%")
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(in_array($status, ['paid', 'unpaid', 'pending', 'expired', 'cancelled', 'refunded'], true), function ($query) use ($status) {
                $query->where('payment_status', $status);
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $totalTransactionsValue = (int) Order::where('payment_status', 'paid')->sum('grand_total');
        $platformCommissionTotal = Schema::hasColumn('shop_orders', 'commission_amount')
            ? (int) ShopOrder::whereNotNull('commission_settled_at')->sum('commission_amount')
            : 0;
        $waitingPaymentCount = Order::where('payment_method', '!=', 'cod')
            ->whereIn('payment_status', ['unpaid', 'pending'])
            ->count();

        $rawServerKey = (string) config('services.midtrans.server_key', '');
        $maskedServerKey = $rawServerKey !== ''
            ? substr($rawServerKey, 0, 10) . str_repeat('*', max(6, strlen($rawServerKey) - 14)) . substr($rawServerKey, -4)
            : 'Belum dikonfigurasi';

        $enabledPaymentMethods = json_decode(
            (string) MarketplaceSetting::getValue('midtrans_enabled_methods', json_encode(['bca', 'gopay', 'dana', 'qris', 'credit_card'])),
            true
        ) ?: [];

        $webhookLogs = Schema::hasTable('payment_webhook_logs')
            ? PaymentWebhookLog::when($search !== '' && $tab === 'gateway', fn ($q) => $q->where('invoice_number', 'like', "%{$search}%"))
                ->when($status !== '' && $tab === 'gateway', fn ($q) => $q->where('transaction_status', $status))
                ->latest()
                ->paginate(10, ['*'], 'log_page')
                ->withQueryString()
            : collect();

        return view('admin.orders.index', compact(
            'tab',
            'rows',
            'totalTransactionsValue',
            'platformCommissionTotal',
            'waitingPaymentCount',
            'maskedServerKey',
            'enabledPaymentMethods',
            'webhookLogs'
        ));
    }

    public function updateGatewaySettings(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'enabled_methods' => ['required', 'array', 'min:1'],
            'enabled_methods.*' => ['string', 'in:bca,bri,bni,gopay,dana,ovo,qris,credit_card,cod'],
        ]);

        MarketplaceSetting::setValue('midtrans_enabled_methods', array_values($validated['enabled_methods']));

        try {
            AdminActivityLogger::log(
                'gateway_settings_updated',
                'Memperbarui metode aktif payment gateway Midtrans',
                null,
                ['enabled_methods' => $validated['enabled_methods']]
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Pengaturan metode pembayaran gateway berhasil disimpan.');
    }

    public function showOrder(Order $order)
    {
        $this->authorizeAdmin();

        $order->load([
            'user',
            'shopOrders.shop',
            'shopOrders.items.product',
        ]);

        return view('admin.marketplace.order', compact('order'));
    }

    /*
    |--------------------------------------------------------------------------
    | PENGIRIMAN
    |--------------------------------------------------------------------------
    */

    public function shipments(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $rows = ShopOrder::with(['order.user', 'shop'])
            ->whereHas('order', function ($query) {
                $query->where('payment_status', 'paid')
                    ->orWhere('payment_method', 'cod');
            })
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('tracking_number', 'like', "%{$search}%")
                        ->orWhere('sub_invoice', 'like', "%{$search}%")
                        ->orWhereHas('order', fn ($o) => $o->where('invoice_number', 'like', "%{$search}%"))
                        ->orWhereHas('shop', fn ($s) => $s->where('name', 'like', "%{$search}%"));
                });
            })
            ->when(
                in_array($status, ['processing', 'shipped', 'delivered', 'completed', 'cancelled'], true),
                function ($query) use ($status) {
                    if (in_array($status, ['delivered', 'completed'], true)) {
                        $query->whereIn('status', ['delivered', 'completed']);
                    } else {
                        $query->where('status', $status);
                    }
                }
            )
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $couriers = Schema::hasTable('couriers')
            ? Courier::orderBy('name')->get()
            : collect();

        return view('admin.shipments.index', compact('rows', 'couriers'));
    }

    public function toggleCourier(Courier $courier)
    {
        $this->authorizeAdmin();

        $courier->update(['is_active' => !$courier->is_active]);

        try {
            AdminActivityLogger::log(
                'courier_toggled',
                ($courier->is_active ? 'Mengaktifkan kurir ' : 'Menonaktifkan kurir ') . $courier->name,
                $courier
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', "Status kurir {$courier->name} diperbarui.");
    }

    /*
    |--------------------------------------------------------------------------
    | LAPORAN & PENGATURAN
    |--------------------------------------------------------------------------
    */

    public function reports(Request $request)
    {
        $this->authorizeAdmin();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', '');

        $paidOrders = Order::where('payment_status', 'paid');

        $summary = [
            'total_orders' => Order::count(),
            'paid_orders' => (clone $paidOrders)->count(),
            'gross_sales' => (int) (clone $paidOrders)->sum('grand_total'),
            'total_commission' => Schema::hasColumn('shop_orders', 'commission_amount')
                ? (int) ShopOrder::whereNotNull('commission_settled_at')->sum('commission_amount')
                : 0,
        ];

        $topShops = Shop::query()
            ->when($search !== '', fn ($q) => $q->where('name', 'like', "%{$search}%")->orWhere('city', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($q) => $q->where('status', 'active')->whereNull('suspended_at'))
            ->when($status === 'pending', fn ($q) => $q->where('status', 'pending'))
            ->withCount([
                'shopOrders as completed_orders_count' => fn ($q) => $q->whereIn('status', ['delivered', 'completed']),
            ])
            ->withSum([
                'shopOrders as total_sales' => fn ($q) => $q->whereIn('status', ['delivered', 'completed']),
            ], 'subtotal')
            ->orderByDesc('total_sales')
            ->paginate(10)
            ->withQueryString();

        $activityLogs = Schema::hasTable('admin_activity_logs')
            ? AdminActivityLog::with('admin')->latest('created_at')->take(12)->get()
            : collect();

        $settings = [
            'marketplace_name' => MarketplaceSetting::getValue('marketplace_name', config('app.name', 'Foodora Market')),
            'support_email' => MarketplaceSetting::getValue('support_email', 'support@foodoramarket.id'),
            'maintenance_mode' => MarketplaceSetting::getValue('maintenance_mode', '0'),
        ];

        return view('admin.reports.index', compact('summary', 'topShops', 'activityLogs', 'settings'));
    }

    public function settings()
    {
        return redirect()->route('admin.reports.index', ['tab' => 'settings']);
    }

    public function updateSettings(Request $request)
    {
        $this->authorizeAdmin();

        $validated = $request->validate([
            'marketplace_name' => ['required', 'string', 'max:100'],
            'support_email' => ['required', 'email', 'max:150'],
            'maintenance_mode' => ['nullable', 'boolean'],
        ]);

        MarketplaceSetting::setValue('marketplace_name', $validated['marketplace_name']);
        MarketplaceSetting::setValue('support_email', $validated['support_email']);
        MarketplaceSetting::setValue('maintenance_mode', $request->boolean('maintenance_mode') ? '1' : '0');

        try {
            AdminActivityLogger::log(
                'marketplace_settings_updated',
                'Memperbarui pengaturan umum marketplace',
                null,
                $validated
            );
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Pengaturan umum marketplace berhasil disimpan.');
    }
}