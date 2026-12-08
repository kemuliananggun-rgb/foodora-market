@php
    $navUser = Auth::user();
    $cartCount = $navUser ? (int) $navUser->carts()->sum('quantity') : 0;
@endphp

<nav x-data="{ open: false, accountOpen: false }"
     class="sticky top-0 z-50 bg-[#0B1930] text-white border-b border-[#34547C]/40 shadow-sm">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6">
        <div class="h-[68px] flex items-center justify-between gap-4">

            {{-- Logo Foodora Market --}}
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
                <div class="w-9 h-9 rounded-[10px] bg-white text-[#0B1930] flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                    </svg>
                </div>
                <span class="text-lg font-extrabold tracking-tight text-white whitespace-nowrap">
                    Foodora Market
                </span>
            </a>

            {{-- Kolom Pencarian Putih (Desktop) --}}
            <form action="{{ route('home') }}" method="GET" class="hidden md:flex flex-1 max-w-md mx-2">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <div class="relative w-full">
                    <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#57534E] pointer-events-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                    </span>
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari makanan, minuman, dan toko"
                           aria-label="Cari makanan, minuman, dan toko"
                           class="w-full h-[40px] bg-white text-[#1F2937] placeholder-[#57534E] text-sm rounded-[10px] pl-10 pr-20 border border-transparent focus:outline-none focus:ring-2 focus:ring-[#E3EAF3]">
                    <button type="submit"
                            class="absolute right-1.5 top-1/2 -translate-y-1/2 h-[30px] px-3 rounded-[7px] bg-[#0B1930] hover:bg-[#34547C] text-white text-xs font-semibold transition">
                        Cari
                    </button>
                </div>
            </form>

            {{-- Tautan Navigasi Pelanggan --}}
            <div class="flex items-center gap-2 sm:gap-3 shrink-0">

                {{-- Keranjang --}}
                <a href="{{ auth()->check() ? route('cart.index') : route('login') }}"
                   class="relative inline-flex items-center gap-2 px-3 py-2 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C] transition {{ request()->routeIs('cart.*') ? 'bg-[#34547C]' : '' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12h11.2L21 7H6"/>
                        <circle cx="9" cy="20" r="1.2"/>
                        <circle cx="18" cy="20" r="1.2"/>
                    </svg>
                    <span class="hidden sm:inline">Keranjang</span>
                    <span class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full bg-[#E3EAF3] text-[#0B1930] text-[11px] font-extrabold">
                        {{ $cartCount }}
                    </span>
                </a>

                @auth
                    {{-- Pesanan --}}
                    <a href="{{ route('orders.index') }}"
                       class="hidden sm:inline-flex items-center gap-2 px-3 py-2 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C] transition {{ request()->routeIs('orders.*') ? 'bg-[#34547C]' : '' }}">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6"/>
                        </svg>
                        <span>Pesanan</span>
                    </a>

                    {{-- Akun Dropdown --}}
                    <div class="relative hidden sm:block"
                         @click.outside="accountOpen = false"
                         @keydown.escape.window="accountOpen = false">
                        <button type="button"
                                @click="accountOpen = !accountOpen"
                                :aria-expanded="accountOpen"
                                class="inline-flex items-center gap-2 px-3 py-2 rounded-[10px] text-sm font-semibold bg-white/10 hover:bg-[#34547C] text-white transition">
                            <span class="w-6 h-6 rounded-full bg-[#E3EAF3] text-[#0B1930] text-xs font-extrabold flex items-center justify-center">
                                {{ strtoupper(mb_substr($navUser->name, 0, 1)) }}
                            </span>
                            <span class="max-w-[100px] truncate">Akun</span>
                            <svg class="w-4 h-4 text-[#E3EAF3]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9l6 6 6-6"/>
                            </svg>
                        </button>

                        <div x-show="accountOpen"
                             x-cloak
                             x-transition
                             class="absolute right-0 top-full mt-2 w-60 bg-white text-[#1F2937] border border-[#E7E5E4] rounded-[12px] shadow-xl overflow-hidden z-50">
                            <div class="px-4 py-3 bg-[#F5F7FA] border-b border-[#E7E5E4]">
                                <p class="text-sm font-bold text-[#0B1930] truncate">{{ $navUser->name }}</p>
                                <p class="text-xs text-[#57534E] truncate mt-0.5">{{ $navUser->email }}</p>
                            </div>

                            <div class="p-1.5 space-y-0.5 text-sm">
                                <a href="{{ route('profile.edit') }}"
                                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium hover:bg-[#EAF0F8] hover:text-[#0B1930] transition">
                                    <svg class="w-4 h-4 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <circle cx="12" cy="8" r="4"/>
                                        <path stroke-linecap="round" d="M5 20a7 7 0 0114 0"/>
                                    </svg>
                                    Profil & Alamat
                                </a>

                                <a href="{{ route('orders.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium hover:bg-[#EAF0F8] hover:text-[#0B1930] transition">
                                    <svg class="w-4 h-4 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3z"/>
                                    </svg>
                                    Pesanan Saya
                                </a>

                                @if (\Illuminate\Support\Facades\Route::has('complaints.index'))
                                    <a href="{{ route('complaints.index') }}"
                                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium hover:bg-[#EAF0F8] hover:text-[#0B1930] transition">
                                        <svg class="w-4 h-4 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M4.93 19h14.14a2 2 0 001.73-3L13.73 4a2 2 0 00-3.46 0L3.2 16a2 2 0 001.73 3z"/>
                                        </svg>
                                        Komplain & Retur
                                    </a>
                                @endif

                                <a href="{{ route('chats.index') }}"
                                   class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-medium hover:bg-[#EAF0F8] hover:text-[#0B1930] transition">
                                    <svg class="w-4 h-4 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z"/>
                                    </svg>
                                    Chat & Bantuan
                                </a>

                                @if ($navUser->hasRole('vendor'))
                                    <div class="my-1 border-t border-[#E7E5E4]"></div>
                                    <a href="{{ route('vendor.products.index') }}"
                                       class="flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-semibold text-[#0B1930] bg-[#E3EAF3]/60 hover:bg-[#E3EAF3] transition">
                                        <svg class="w-4 h-4 text-[#0B1930]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                                        </svg>
                                        Seller Center
                                    </a>
                                @endif

                                <div class="my-1 border-t border-[#E7E5E4]"></div>

                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button type="submit"
                                            class="w-full flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-semibold text-[#991B1B] hover:bg-[#FEE2E2] transition text-left">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 21H5a2 2 0 01-2-2V5a2 2 0 012-2h4m7 14l5-5-5-5m5 5H9"/>
                                        </svg>
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @else
                    <a href="{{ route('orders.index') }}"
                       class="hidden sm:inline-flex items-center gap-1.5 px-3 py-2 rounded-[10px] text-sm font-semibold text-white/90 hover:bg-[#34547C] transition">
                        Pesanan
                    </a>

                    <a href="{{ route('login') }}"
                       class="hidden sm:inline-flex items-center px-3.5 h-[38px] rounded-[10px] text-xs font-bold bg-white text-[#0B1930] hover:bg-[#E3EAF3] transition">
                        Akun
                    </a>
                @endauth

                {{-- Hamburger Mobile --}}
                <button type="button"
                        @click="open = !open"
                        :aria-expanded="open"
                        aria-label="Menu navigasi"
                        class="sm:hidden inline-flex items-center justify-center w-10 h-10 rounded-[10px] bg-white/10 hover:bg-[#34547C] text-white transition">
                    <svg x-show="!open" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <svg x-show="open" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
        </div>

        {{-- Kolom Pencarian Putih (Mobile) --}}
        <div class="md:hidden pb-3">
            <form action="{{ route('home') }}" method="GET" class="relative">
                <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-[#57534E] pointer-events-none">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <circle cx="11" cy="11" r="7"/>
                        <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                    </svg>
                </span>
                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari makanan, minuman, dan toko"
                       class="w-full h-[40px] bg-white text-[#1F2937] placeholder-[#57534E] text-sm rounded-[10px] pl-10 pr-16 border border-transparent focus:outline-none">
                <button type="submit"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 h-[30px] px-3 rounded-[7px] bg-[#0B1930] text-white text-xs font-semibold">
                    Cari
                </button>
            </form>
        </div>
    </div>

    {{-- Drawer Mobile --}}
    <div x-show="open"
         x-cloak
         x-transition
         class="sm:hidden bg-[#0B1930] border-t border-[#34547C]/50 px-4 py-4 space-y-2">
        <a href="{{ route('home') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
            Beranda
        </a>
        @auth
            <a href="{{ route('cart.index') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
                Keranjang ({{ $cartCount }})
            </a>
            <a href="{{ route('orders.index') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
                Pesanan Saya
            </a>
            <a href="{{ route('profile.edit') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
                Profil & Alamat
            </a>
            @if (\Illuminate\Support\Facades\Route::has('complaints.index'))
                <a href="{{ route('complaints.index') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
                    Komplain & Retur
                </a>
            @endif
            <a href="{{ route('chats.index') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold text-white hover:bg-[#34547C]">
                Chat & Bantuan
            </a>
            @if ($navUser->hasRole('vendor'))
                <a href="{{ route('vendor.products.index') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold bg-[#34547C] text-white">
                    Seller Center
                </a>
            @endif
            <form method="POST" action="{{ route('logout') }}" class="pt-2 border-t border-[#34547C]/40">
                @csrf
                <button type="submit" class="w-full text-left px-3.5 py-2.5 rounded-[10px] text-sm font-semibold bg-[#FEE2E2] text-[#991B1B]">
                    Keluar
                </button>
            </form>
        @else
            <a href="{{ route('login') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold bg-white text-[#0B1930] text-center">
                Masuk
            </a>
            <a href="{{ route('register') }}" class="block px-3.5 py-2.5 rounded-[10px] text-sm font-semibold border border-white/40 text-white text-center">
                Daftar Akun
            </a>
        @endauth
    </div>
</nav>
