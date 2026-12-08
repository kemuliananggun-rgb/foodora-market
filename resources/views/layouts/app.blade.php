<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? config('app.name', 'Foodora Market') }}</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            50: '#F5F7FA',
                            100: '#EAF0F8',
                            200: '#E3EAF3',
                            300: '#C4D2E5',
                            400: '#8DA3C0',
                            500: '#4F6E94',
                            600: '#34547C',
                            700: '#253F61',
                            800: '#162B4D',
                            900: '#0B1930',
                            950: '#071222'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif']
                    }
                }
            }
        }
    </script>

    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <style>
        html {
            scroll-behavior: smooth;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #F5F7FA;
            color: #1F2937;
        }

        [x-cloak] {
            display: none !important;
        }

        button, a, input, select, textarea {
            -webkit-tap-highlight-color: transparent;
        }

        .foodora-card {
            background: #FFFFFF;
            border: 1px solid #E7E5E4;
            border-radius: 12px;
        }

        .foodora-input {
            width: 100%;
            min-height: 42px;
            border: 1px solid #A8A29E;
            border-radius: 10px;
            background: #FFFFFF;
            color: #1F2937;
            font-size: 14px;
            padding: 8px 12px;
            transition: border-color .15s ease, box-shadow .15s ease;
        }

        .foodora-input:focus {
            outline: none;
            border-color: #0B1930;
            box-shadow: 0 0 0 3px rgba(52, 84, 124, 0.14);
        }

        .foodora-button {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            background: #0B1930;
            color: #FFFFFF;
            border-radius: 10px;
            font-weight: 600;
            transition: background-color .15s ease;
        }

        .foodora-button:hover {
            background: #34547C;
        }

        .foodora-button-secondary {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            min-height: 42px;
            background: #FFFFFF;
            color: #0B1930;
            border: 1.5px solid #0B1930;
            border-radius: 10px;
            font-weight: 600;
            transition: background-color .15s ease;
        }

        .foodora-button-secondary:hover {
            background: #EAF0F8;
        }

        ::selection {
            background: #0B1930;
            color: #FFFFFF;
        }
    </style>

    @stack('styles')
</head>
@php
    $isAdminShell = Auth::check() && Auth::user()->hasRole('admin');
    $isSellerShell = !$isAdminShell && Auth::check() && Auth::user()->hasRole('vendor') && Auth::user()->shop && request()->routeIs('vendor.*');
@endphp
<body class="antialiased min-h-screen flex flex-col bg-[#F5F7FA] text-[#1F2937]">

    @if ($isAdminShell)
        {{-- ADMIN CONSOLE SHELL: Sidebar Navy #0B1930 + Topbar Navy --}}
        <div x-data="{ sidebarOpen: false }" class="min-h-screen flex bg-[#F5F7FA]">
            @include('partials.admin-menu')

            <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
                {{-- Bar Atas Navy Admin --}}
                <header class="sticky top-0 z-30 h-16 bg-[#0B1930] text-white border-b border-[#34547C]/40 px-4 sm:px-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 flex-1 min-w-0">
                        <button type="button"
                                @click="sidebarOpen = true"
                                aria-label="Buka menu admin"
                                class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-[6px] bg-[#34547C] text-white shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <form action="{{ \Illuminate\Support\Facades\Route::has('admin.search') ? route('admin.search') : route('dashboard') }}"
                              method="GET"
                              class="flex-1 max-w-xl">
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[#57534E] pointer-events-none">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="11" cy="11" r="7"/>
                                        <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                                    </svg>
                                </span>
                                <input type="search"
                                       name="q"
                                       value="{{ request('q') }}"
                                       placeholder="Cari pengguna, toko, produk, atau transaksi"
                                       class="w-full h-9 bg-white text-[#1F2937] placeholder-[#57534E] text-xs sm:text-sm rounded-[6px] pl-9 pr-16 border border-transparent focus:outline-none">
                                <button type="submit"
                                        class="absolute right-1 top-1/2 -translate-y-1/2 h-7 px-2.5 rounded-[4px] bg-[#0B1930] hover:bg-[#34547C] text-white text-xs font-semibold">
                                    Cari
                                </button>
                            </div>
                        </form>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-[6px] bg-[#34547C] text-white text-xs font-bold">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 2l8 4v6c0 5-8 10-8 10S4 17 4 12V6l8-4z"/>
                            </svg>
                            Mode Admin
                        </span>
                    </div>
                </header>

                @isset($header)
                    <div class="bg-white border-b border-[#E7E5E4] px-4 sm:px-6 py-4">
                        {{ $header }}
                    </div>
                @endisset

                <main class="flex-1 p-4 sm:p-6">
                    {{ $slot }}
                </main>
            </div>
        </div>
    @elseif ($isSellerShell)
        @php
            $topShop = Auth::user()->shop;
            $shopAvgRating = round((float) ($topShop->reviews()->avg('rating') ?? 0), 1);
            $shopIsOpen = $topShop->is_active && ($topShop->is_open ?? true);
        @endphp
        {{-- SELLER CENTER SHELL: Sidebar Putih #FFFFFF + Bar Atas Putih --}}
        <div x-data="{ sellerSidebarOpen: false }" class="min-h-screen flex bg-[#F5F7FA]">
            @include('partials.seller-menu')

            <div class="flex-1 flex flex-col min-w-0 lg:pl-64">
                {{-- Bar Atas Putih Seller --}}
                <header class="sticky top-0 z-30 h-16 bg-white border-b border-[#E7E5E4] px-4 sm:px-6 flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3 min-w-0">
                        <button type="button"
                                @click="sellerSidebarOpen = true"
                                aria-label="Buka menu seller"
                                class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full border border-[#E7E5E4] text-[#0B1930] hover:bg-[#E3EAF3] shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                            </svg>
                        </button>

                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-9 h-9 rounded-full bg-[#E3EAF3] text-[#0B1930] font-extrabold text-xs flex items-center justify-center overflow-hidden shrink-0">
                                @if ($topShop->logo)
                                    <img src="{{ asset('storage/' . $topShop->logo) }}" alt="{{ $topShop->name }}" class="w-full h-full object-cover">
                                @else
                                    {{ strtoupper(mb_substr($topShop->name, 0, 2)) }}
                                @endif
                            </div>

                            <div class="min-w-0">
                                <div class="flex items-center gap-2.5 flex-wrap">
                                    <span class="text-sm sm:text-base font-extrabold text-[#0B1930] truncate">{{ $topShop->name }}</span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#E3EAF3] text-[#0B1930]">
                                        <svg class="w-3.5 h-3.5 text-[#0B1930]" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                        </svg>
                                        {{ $shopAvgRating > 0 ? number_format($shopAvgRating, 1) : 'Baru' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex items-center gap-2.5 shrink-0">
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold {{ $shopIsOpen ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#FEE2E2] text-[#991B1B]' }}">
                            <span class="w-2 h-2 rounded-full bg-current"></span>
                            {{ $shopIsOpen ? 'Toko buka' : ($topShop->is_suspended ? 'Dinonaktifkan' : 'Toko tutup') }}
                        </span>
                    </div>
                </header>

                @isset($header)
                    <div class="bg-white border-b border-[#E7E5E4] px-4 sm:px-6 py-4">
                        {{ $header }}
                    </div>
                @endisset

                <main class="flex-1 p-5 sm:p-7">
                    {{ $slot }}
                </main>
            </div>
        </div>
    @else
        {{-- CUSTOMER / GUEST / VENDOR SHELL --}}
        @include('layouts.navigation')

        @isset($header)
            <header class="bg-white border-b border-[#E7E5E4]">
                <div class="max-w-[1200px] mx-auto py-5 px-4 sm:px-6">
                    {{ $header }}
                </div>
            </header>
        @endisset

        <main class="flex-1 pb-20">
            {{ $slot }}
        </main>

        <footer class="bg-white border-t border-[#E7E5E4]">
            <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 flex flex-col sm:flex-row justify-between items-center gap-4 text-xs text-[#57534E]">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-[#0B1930] text-white flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                        </svg>
                    </div>
                    <div>
                        <span class="font-extrabold text-sm text-[#0B1930]">Foodora Market</span>
                        <span class="hidden sm:inline text-[#57534E]"> — Marketplace Makanan & Minuman Multi-Vendor</span>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-4">
                    <a href="{{ route('home') }}" class="hover:text-[#0B1930] font-medium">Beranda</a>
                    @auth
                        <a href="{{ route('orders.index') }}" class="hover:text-[#0B1930] font-medium">Pesanan Saya</a>
                        @if (\Illuminate\Support\Facades\Route::has('complaints.index'))
                            <a href="{{ route('complaints.index') }}" class="hover:text-[#0B1930] font-medium">Komplain & Retur</a>
                        @endif
                        <a href="{{ route('chats.index') }}" class="hover:text-[#0B1930] font-medium">Bantuan</a>
                    @endauth
                    <span>&copy; {{ date('Y') }} Foodora Market</span>
                </div>
            </div>
        </footer>

        @auth
            @php
                $authUser = Auth::user();
                $unreadCount = \App\Models\Message::whereHas(
                    'conversation',
                    function ($q) use ($authUser) {
                        $q->where('user_id', $authUser->id);
                        if ($authUser->shop) {
                            $q->orWhere('shop_id', $authUser->shop->id);
                        }
                    }
                )
                    ->where('sender_id', '!=', $authUser->id)
                    ->where('is_read', false)
                    ->count();

                if ($authUser->hasRole('vendor') && $authUser->shop) {
                    $chatRoute = route('vendor.chats.index');
                    $chatLabel = 'Chat Pembeli';
                } else {
                    $chatRoute = route('chats.index');
                    $chatLabel = 'Chat & Bantuan';
                }
            @endphp

            @unless (request()->routeIs('chats.*', 'vendor.chats.*'))
                <div class="fixed bottom-5 right-5 z-40">
                    <a href="{{ $chatRoute }}"
                       class="inline-flex items-center gap-2.5 bg-[#0B1930] hover:bg-[#34547C] text-white px-4 py-3 rounded-full shadow-lg border border-white/15 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.38 8.38 0 01-.9 3.8A8.5 8.5 0 0112.5 20a8.38 8.38 0 01-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 01-.9-3.8A8.5 8.5 0 018.7 3.9a8.38 8.38 0 013.8-.9h.5a8.48 8.48 0 018 8v.5z"/>
                        </svg>
                        <span class="text-xs font-bold">{{ $chatLabel }}</span>
                        @if ($unreadCount > 0)
                            <span class="bg-[#E3EAF3] text-[#0B1930] rounded-full px-2 py-0.5 text-[11px] font-extrabold">
                                {{ $unreadCount }}
                            </span>
                        @endif
                    </a>
                </div>
            @endunless
        @endauth
    @endif

    @stack('scripts')
</body>
</html>
