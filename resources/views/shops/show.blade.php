<x-app-layout :title="$shop->name . ' — Foodora Market'">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        {{-- Header Profil Toko --}}
        <x-ui.card class="flex flex-col sm:flex-row sm:items-center justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4">
                <div class="w-16 h-16 rounded-[12px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center overflow-hidden shrink-0 border border-[#E7E5E4]">
                    @if ($shop->logo)
                        <img src="{{ asset('storage/' . $shop->logo) }}" alt="{{ $shop->name }}" class="w-full h-full object-cover">
                    @else
                        <span class="text-xl font-extrabold">{{ strtoupper(mb_substr($shop->name, 0, 2)) }}</span>
                    @endif
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="text-xl font-extrabold text-[#0B1930]">{{ $shop->name }}</h1>
                        <x-ui.status-tag tone="success">Toko Aktif</x-ui.status-tag>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 text-xs text-[#57534E]">
                        <span class="inline-flex items-center gap-1">
                            <svg class="w-3.5 h-3.5 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"/>
                                <circle cx="12" cy="11" r="2"/>
                            </svg>
                            {{ $shop->city ?: 'Indonesia' }}
                        </span>
                        <span>{{ $products->total() }} produk</span>
                        <span>{{ number_format($totalShopSold, 0, ',', '.') }} terjual</span>
                    </div>
                    @if ($shop->description)
                        <p class="text-sm text-[#57534E] pt-1 max-w-2xl">{{ $shop->description }}</p>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                @auth
                    @if (!Auth::user()->hasRole('admin') && (int) Auth::id() !== (int) $shop->user_id)
                        <x-ui.button :href="route('chats.vendor', $shop)" variant="primary" size="sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z"/>
                            </svg>
                            Chat Toko
                        </x-ui.button>
                    @endif
                @else
                    <x-ui.button :href="route('login')" variant="secondary" size="sm">
                        Masuk untuk Chat
                    </x-ui.button>
                @endauth
            </div>
        </x-ui.card>

        {{-- Filter Produk Toko --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex gap-2 overflow-x-auto pb-1">
                <a href="{{ route('shops.show', $shop) }}"
                   class="shrink-0 px-3.5 py-2 rounded-[10px] text-xs font-bold transition {{ !request('category') ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]' : 'bg-white border border-[#E7E5E4] text-[#1F2937]' }}">
                    Semua Menu
                </a>
                @foreach ($categories as $cat)
                    <a href="{{ route('shops.show', [$shop, 'category' => $cat->slug, 'search' => request('search')]) }}"
                       class="shrink-0 px-3.5 py-2 rounded-[10px] text-xs font-bold transition {{ request('category') === $cat->slug ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]' : 'bg-white border border-[#E7E5E4] text-[#1F2937]' }}">
                        {{ $cat->name }}
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('shops.show', $shop) }}" class="flex gap-2">
                @if (request('category'))
                    <input type="hidden" name="category" value="{{ request('category') }}">
                @endif
                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari di toko ini..."
                       class="foodora-input sm:w-56 !min-h-[38px]">
                <x-ui.button type="submit" variant="primary" size="sm">Cari</x-ui.button>
            </form>
        </div>

        {{-- Daftar Produk Toko --}}
        @if ($products->isNotEmpty())
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
                @foreach ($products as $product)
                    <x-ui.product-card :product="$product" />
                @endforeach
            </div>

            @if ($products->hasPages())
                <div class="pt-2">
                    {{ $products->links() }}
                </div>
            @endif
        @else
            <x-ui.card class="text-center py-12">
                <h3 class="text-base font-bold text-[#1F2937]">Menu belum tersedia</h3>
                <p class="text-sm text-[#57534E] mt-1">Toko ini belum memiliki produk yang sesuai filter Anda.</p>
            </x-ui.card>
        @endif

    </div>
</x-app-layout>
