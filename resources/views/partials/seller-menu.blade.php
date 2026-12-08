@php
    $sellerUser = Auth::user();
    $sellerShop = $sellerUser->shop;

    $ordersToShipCount = $sellerShop
        ? \App\Models\ShopOrder::where('shop_id', $sellerShop->id)
            ->where('status', 'processing')
            ->whereHas('order', fn ($q) => $q->where('payment_status', 'paid')->orWhere('payment_method', 'cod'))
            ->count()
        : 0;

    $unreadChatCount = $sellerShop
        ? \App\Models\Message::whereHas('conversation', fn ($q) => $q->where('type', 'vendor_chat')->where('shop_id', $sellerShop->id))
            ->where('sender_id', '!=', $sellerUser->id)
            ->where('is_read', false)
            ->count()
        : 0;

    $unrepliedReviewCount = ($sellerShop && \Illuminate\Support\Facades\Schema::hasTable('reviews'))
        ? \App\Models\Review::whereHas('product', fn ($q) => $q->where('shop_id', $sellerShop->id))
            ->whereNull('seller_reply')
            ->count()
        : 0;

    $openComplaintCount = ($sellerShop && \Illuminate\Support\Facades\Schema::hasTable('order_complaints'))
        ? \App\Models\OrderComplaint::whereHas('shopOrder', fn ($q) => $q->where('shop_id', $sellerShop->id))
            ->whereIn('status', ['open', 'reviewing'])
            ->count()
        : 0;

    $sellerSidebarMenus = [
        [
            'title' => 'Dashboard',
            'route' => 'vendor.dashboard',
            'params' => [],
            'is_active' => request()->routeIs('vendor.dashboard'),
            'badge' => 0,
            'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
        ],
        [
            'title' => 'Pesanan',
            'route' => 'vendor.orders.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.orders.*'),
            'badge' => $ordersToShipCount,
            'icon' => 'M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6',
        ],
        [
            'title' => 'Produk',
            'route' => 'vendor.products.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.products.*'),
            'badge' => 0,
            'icon' => 'M3 7l9-4 9 4v10l-9 4-9-4V7zm0 0l9 5 9-5M12 12v9',
        ],
        [
            'title' => 'Stok',
            'route' => 'vendor.stocks.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.stocks.*'),
            'badge' => 0,
            'icon' => 'M4 7h16M4 12h16M4 17h10',
        ],
        [
            'title' => 'Chat pelanggan',
            'route' => 'vendor.chats.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.chats.*'),
            'badge' => $unreadChatCount,
            'icon' => 'M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z',
        ],
        [
            'title' => 'Ulasan & rating',
            'route' => 'vendor.interactions.index',
            'params' => ['tab' => 'reviews'],
            'is_active' => request()->routeIs('vendor.interactions.*') && request('tab', 'reviews') === 'reviews',
            'badge' => $unrepliedReviewCount,
            'icon' => 'M12 3l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.8 6.2 20.9l1.1-6.5L2.6 9.8l6.5-.9L12 3z',
        ],
        [
            'title' => 'Retur & komplain',
            'route' => 'vendor.interactions.index',
            'params' => ['tab' => 'complaints'],
            'is_active' => request()->routeIs('vendor.interactions.*') && request('tab') === 'complaints',
            'badge' => $openComplaintCount,
            'icon' => 'M12 9v4m0 4h.01M4.93 19h14.14a2 2 0 001.73-3L13.73 4a2 2 0 00-3.46 0L3.2 16a2 2 0 001.73 3z',
        ],
        [
            'title' => 'Saldo & pencairan',
            'route' => 'vendor.finance.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.finance.*'),
            'badge' => 0,
            'icon' => 'M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6',
        ],
        [
            'title' => 'Promo & flash sale',
            'route' => 'vendor.promotions.index',
            'params' => [],
            'is_active' => request()->routeIs('vendor.promotions.*'),
            'badge' => 0,
            'icon' => 'M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6m16 0V8a2 2 0 00-2-2H6a2 2 0 00-2 2v4m16 0H4',
        ],
        [
            'title' => 'Pengaturan toko',
            'route' => 'vendor.settings.edit',
            'params' => [],
            'is_active' => request()->routeIs('vendor.settings.*', 'vendor.payment-settings.*'),
            'badge' => 0,
            'icon' => 'M12 15a3 3 0 100-6 3 3 0 000 6zm7.4-3a7.4 7.4 0 00-.1-1.3l2-1.5-2-3.4-2.4 1a7.4 7.4 0 00-2.2-1.3L14.3 3h-4.6l-.4 2.5a7.4 7.4 0 00-2.2 1.3l-2.4-1-2 3.4 2 1.5a7.4 7.4 0 000 2.6l-2 1.5 2 3.4 2.4-1a7.4 7.4 0 002.2 1.3l.4 2.5h4.6l.4-2.5a7.4 7.4 0 002.2-1.3l2.4 1 2-3.4-2-1.5c.1-.4.1-.9.1-1.3z',
        ],
    ];
@endphp

{{-- Sidebar Putih dengan Border Kanan #E7E5E4 --}}
<aside class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-[#E7E5E4] flex flex-col transition-transform duration-200 lg:translate-x-0"
       :class="sellerSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

    {{-- Brand Seller --}}
    <div class="h-16 px-5 flex items-center justify-between border-b border-[#E7E5E4] shrink-0">
        <a href="{{ \Illuminate\Support\Facades\Route::has('vendor.dashboard') ? route('vendor.dashboard') : route('vendor.products.index') }}" class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-full bg-[#0B1930] text-white flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                </svg>
            </div>
            <div>
                <div class="text-sm font-extrabold text-[#0B1930] leading-none">Foodora Seller</div>
                <div class="text-[11px] text-[#57534E] mt-1 font-medium">Pusat Penjual</div>
            </div>
        </a>

        <button type="button"
                @click="sellerSidebarOpen = false"
                aria-label="Tutup menu seller"
                class="lg:hidden p-1.5 rounded-full text-[#57534E] hover:bg-[#E3EAF3]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    {{-- Menu Sidebar Seller --}}
    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1">
        @foreach ($sellerSidebarMenus as $menu)
            @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                @php
                    $isActive = (bool) ($menu['is_active'] ?? false);
                @endphp
                <a href="{{ route($menu['route'], $menu['params'] ?? []) }}"
                   class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 rounded-xl text-xs sm:text-[13px] transition
                   {{ $isActive
                       ? 'bg-[#E3EAF3] text-[#0B1930] font-bold'
                       : 'text-[#57534E] font-medium hover:bg-[#F5F7FA] hover:text-[#0B1930]' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-[#0B1930]' : 'text-[#34547C]' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                        </svg>
                        <span class="truncate">{{ $menu['title'] }}</span>
                    </span>

                    @if (($menu['badge'] ?? 0) > 0)
                        <span class="px-2 py-0.5 rounded-full bg-[#0B1930] text-white text-[10px] font-extrabold shrink-0">
                            {{ $menu['badge'] }}
                        </span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    {{-- Footer Akun Seller --}}
    <div class="p-4 border-t border-[#E7E5E4] space-y-2.5 shrink-0">
        <a href="{{ route('home') }}"
           class="w-full inline-flex items-center justify-center gap-2 min-h-[38px] rounded-full border-[1.5px] border-[#0B1930] text-[#0B1930] text-xs font-semibold hover:bg-[#EAF0F8] transition">
            Lihat Marketplace
        </a>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full inline-flex items-center justify-center gap-2 min-h-[38px] rounded-full bg-[#FEE2E2] text-[#991B1B] text-xs font-semibold hover:bg-red-200 transition">
                Keluar
            </button>
        </form>
    </div>
</aside>

<div x-show="sellerSidebarOpen"
     x-cloak
     @click="sellerSidebarOpen = false"
     class="fixed inset-0 z-40 bg-black/30 lg:hidden"></div>