@php
    $adminUser = Auth::user();
    $pendingShopsCount = \Illuminate\Support\Facades\Schema::hasTable('shops')
        ? \App\Models\Shop::where('status', 'pending')->whereNull('suspended_at')->count()
        : 0;
    $pendingPayoutsCount = \Illuminate\Support\Facades\Schema::hasTable('payout_requests')
        ? \App\Models\PayoutRequest::where('status', 'pending')->count()
        : 0;
    $openComplaintsCount = \Illuminate\Support\Facades\Schema::hasTable('order_complaints')
        ? \App\Models\OrderComplaint::where('status', 'open')->count()
        : 0;

    $adminSidebarMenus = [
        ['title' => 'Dashboard', 'route' => 'dashboard', 'active' => ['dashboard'], 'badge' => 0, 'icon' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
        ['title' => 'Pengguna & seller', 'route' => 'admin.users.index', 'active' => ['admin.users.*'], 'badge' => 0, 'icon' => 'M16 21v-2a4 4 0 00-4-4H6a4 4 0 00-4 4v2M9 7a4 4 0 100 8 4 4 0 000-8zm13 14v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75'],
        ['title' => 'Toko & verifikasi', 'route' => 'admin.shops.index', 'active' => ['admin.shops.*'], 'badge' => $pendingShopsCount, 'icon' => 'M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7'],
        ['title' => 'Produk', 'route' => 'admin.products.index', 'active' => ['admin.products.*'], 'badge' => 0, 'icon' => 'M3 7l9-4 9 4v10l-9 4-9-4V7zm0 0l9 5 9-5M12 12v9'],
        ['title' => 'Kategori', 'route' => 'admin.categories.index', 'active' => ['admin.categories.*'], 'badge' => 0, 'icon' => 'M4 6h16M4 12h16M4 18h10'],
        ['title' => 'Pesanan & pembayaran', 'route' => 'admin.orders.index', 'active' => ['admin.orders.*', 'admin.payments.*'], 'badge' => 0, 'icon' => 'M3 5h18v14H3zM3 10h18M7 15h4'],
        ['title' => 'Pengiriman', 'route' => 'admin.shipments.index', 'active' => ['admin.shipments.*'], 'badge' => 0, 'icon' => 'M3 7h11v8H3zM14 10h4l3 3v2h-7v-5zM7 17.5a1.5 1.5 0 100-3 1.5 1.5 0 000 3zm10 0a1.5 1.5 0 100-3 1.5 1.5 0 000 3z'],
        ['title' => 'Komisi', 'route' => 'admin.commissions.index', 'active' => ['admin.commissions.*'], 'badge' => 0, 'icon' => 'M12 2v20M17 5H9.5a3.5 3.5 0 000 7h5a3.5 3.5 0 010 7H6'],
        ['title' => 'Pencairan dana', 'route' => 'admin.payouts.index', 'active' => ['admin.payouts.*'], 'badge' => $pendingPayoutsCount, 'icon' => 'M12 19V5m0 0l-5 5m5-5l5 5M4 21h16'],
        ['title' => 'Retur & pengaduan', 'route' => 'admin.complaints.index', 'active' => ['admin.complaints.*'], 'badge' => $openComplaintsCount, 'icon' => 'M12 9v4m0 4h.01M4.93 19h14.14a2 2 0 001.73-3L13.73 4a2 2 0 00-3.46 0L3.2 16a2 2 0 001.73 3z'],
        ['title' => 'Voucher & flash sale', 'route' => 'admin.promotions.index', 'active' => ['admin.promotions.*'], 'badge' => 0, 'icon' => 'M20 12v6a2 2 0 01-2 2H6a2 2 0 01-2-2v-6m16 0V8a2 2 0 00-2-2H6a2 2 0 00-2 2v4m16 0H4'],
        ['title' => 'Chat & bantuan', 'route' => 'admin.chats.index', 'active' => ['admin.chats.*'], 'badge' => 0, 'icon' => 'M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z'],
        ['title' => 'Laporan & pengaturan', 'route' => 'admin.reports.index', 'active' => ['admin.reports.*', 'admin.settings.*'], 'badge' => 0, 'icon' => 'M4 19h16M7 16V9m5 7V5m5 11v-4'],
    ];

    $searchRoute = \Illuminate\Support\Facades\Route::has('admin.search')
        ? route('admin.search')
        : route('dashboard');
@endphp

{{-- Sidebar Desktop & Mobile Drawer --}}
<aside class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0B1930] text-white flex flex-col border-r border-[#34547C]/40 transition-transform duration-200 lg:translate-x-0"
       :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">

    {{-- Header Sidebar --}}
    <div class="h-16 px-4 flex items-center justify-between border-b border-[#34547C]/40 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
            <div class="w-8 h-8 rounded-[6px] bg-white text-[#0B1930] flex items-center justify-center shrink-0">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                </svg>
            </div>
            <div>
                <div class="text-sm font-extrabold tracking-tight leading-none">Foodora Market</div>
                <div class="text-[10px] uppercase tracking-wider text-[#E3EAF3]/80 mt-0.5 font-semibold">Admin Console</div>
            </div>
        </a>

        <button type="button"
                @click="sidebarOpen = false"
                aria-label="Tutup sidebar"
                class="lg:hidden p-1.5 rounded-[6px] text-white/80 hover:bg-[#34547C]">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
            </svg>
        </button>
    </div>

    {{-- Daftar 13 Menu Urutan Tetap --}}
    <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-1">
        @foreach ($adminSidebarMenus as $menu)
            @if (\Illuminate\Support\Facades\Route::has($menu['route']))
                @php
                    $isActive = request()->routeIs(...$menu['active']);
                @endphp
                <a href="{{ route($menu['route']) }}"
                   class="flex items-center justify-between gap-2.5 px-3 py-2.5 rounded-[6px] text-xs font-semibold transition
                   {{ $isActive
                       ? 'bg-[#34547C] text-white'
                       : 'text-[#E3EAF3]/85 hover:bg-[#34547C]/50 hover:text-white' }}">
                    <span class="flex items-center gap-2.5 min-w-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="{{ $menu['icon'] }}"/>
                        </svg>
                        <span class="truncate">{{ $menu['title'] }}</span>
                    </span>

                    @if (($menu['badge'] ?? 0) > 0)
                        <span class="px-1.5 py-0.5 rounded-[6px] bg-[#E3EAF3] text-[#0B1930] text-[10px] font-extrabold shrink-0">
                            {{ $menu['badge'] }}
                        </span>
                    @endif
                </a>
            @endif
        @endforeach
    </nav>

    {{-- Footer Akun Admin --}}
    <div class="p-3 border-t border-[#34547C]/40 bg-[#071222]/40 shrink-0 space-y-2">
        <div class="flex items-center gap-2.5 px-2">
            <div class="w-8 h-8 rounded-[6px] bg-[#34547C] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                {{ strtoupper(mb_substr($adminUser->name, 0, 1)) }}
            </div>
            <div class="min-w-0">
                <p class="text-xs font-bold text-white truncate">{{ $adminUser->name }}</p>
                <p class="text-[11px] text-[#E3EAF3]/75 truncate">{{ $adminUser->email }}</p>
            </div>
        </div>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit"
                    class="w-full flex items-center justify-center gap-2 min-h-[36px] rounded-[6px] bg-white/10 hover:bg-[#FEE2E2] hover:text-[#991B1B] text-white text-xs font-semibold transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9"/>
                </svg>
                Keluar
            </button>
        </form>
    </div>
</aside>

{{-- Backdrop Mobile --}}
<div x-show="sidebarOpen"
     x-cloak
     @click="sidebarOpen = false"
     class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>
