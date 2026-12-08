<x-app-layout title="Foodora Market — Marketplace Makanan & Minuman">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-8">

        {{-- Banner Flash Sale (#34547C) & Banner Gratis Ongkir --}}
        <section class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-4">
            {{-- Banner Flash Sale --}}
            @php
                $flashEndsIso = $flashSale?->ends_at?->toIso8601String();
            @endphp
            <div class="min-[800px]:col-span-7 bg-[#34547C] text-white rounded-[12px] p-5 flex flex-col justify-between gap-5"
                 x-data="{
                     endsAt: @js($flashEndsIso),
                     hours: '00',
                     minutes: '00',
                     seconds: '00',
                     init() {
                         if (!this.endsAt) return;
                         this.tick();
                         setInterval(() => this.tick(), 1000);
                     },
                     tick() {
                         const diff = Math.max(0, Math.floor((new Date(this.endsAt).getTime() - Date.now()) / 1000));
                         this.hours = String(Math.floor(diff / 3600)).padStart(2, '0');
                         this.minutes = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                         this.seconds = String(diff % 60).padStart(2, '0');
                     }
                 }">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="space-y-2 max-w-md">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-white/15 text-white text-[11px] font-bold uppercase tracking-wider">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 2L3 14h7l-1 8 10-12h-7l1-8z"/>
                            </svg>
                            {{ $flashSale?->badge ?? 'FLASH SALE' }}
                        </span>

                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                            {{ $flashSale?->title ?? 'Temukan Makanan & Minuman Favorit Anda' }}
                        </h1>

                        <p class="text-sm text-white/85 leading-relaxed">
                            {{ $flashSale?->subtitle ?? 'Belanja langsung dari toko kuliner pilihan dengan harga spesial dan pembayaran aman.' }}
                        </p>
                    </div>

                    @if ($flashSale && $flashSale->ends_at)
                        <div class="bg-[#0B1930] rounded-[12px] px-3.5 py-2.5 text-center shrink-0">
                            <p class="text-[10px] uppercase tracking-wider text-white/75 font-semibold mb-1.5">
                                Berakhir dalam
                            </p>
                            <div class="flex items-center gap-1.5 font-extrabold text-sm tabular-nums">
                                <span class="px-2 py-1 rounded-md bg-white/15" x-text="hours">00</span>
                                <span>:</span>
                                <span class="px-2 py-1 rounded-md bg-white/15" x-text="minutes">00</span>
                                <span>:</span>
                                <span class="px-2 py-1 rounded-md bg-white/15" x-text="seconds">00</span>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ $flashSale?->cta_url ?? '#katalog' }}"
                       class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 rounded-[10px] bg-white text-[#0B1930] text-sm font-bold hover:bg-[#E3EAF3] transition">
                        <span>{{ $flashSale?->cta_label ?? 'Belanja Sekarang' }}</span>
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                        </svg>
                    </a>
                </div>
            </div>

            {{-- Banner Gratis Ongkir --}}
            <div class="min-[800px]:col-span-5 bg-[#0B1930] text-white rounded-[12px] p-5 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md bg-[#E3EAF3] text-[#0B1930] text-[11px] font-bold uppercase tracking-wider">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v8H3zM14 10h4l3 3v2h-7v-5z"/>
                            <circle cx="7" cy="17.5" r="1.5"/>
                            <circle cx="17" cy="17.5" r="1.5"/>
                        </svg>
                        {{ $freeShippingPromo?->badge ?? 'GRATIS ONGKIR' }}
                    </span>

                    <h2 class="text-xl font-extrabold tracking-tight">
                        {{ $freeShippingPromo?->title ?? 'Gratis Ongkir Toko Pilihan' }}
                    </h2>

                    <p class="text-sm text-white/80 leading-relaxed">
                        {{ $freeShippingPromo?->subtitle ?? 'Pakai voucher ongkos kirim langsung di halaman keranjang dan checkout.' }}
                    </p>
                </div>

                <div class="flex items-center justify-between gap-3 pt-2 border-t border-white/15">
                    <a href="{{ auth()->check() ? route('cart.index') : route('login') }}"
                       class="inline-flex items-center gap-2 min-h-[40px] px-4 rounded-[10px] border-[1.5px] border-white text-white text-sm font-semibold hover:bg-white hover:text-[#0B1930] transition">
                        {{ $freeShippingPromo?->cta_label ?? 'Cek Voucher di Keranjang' }}
                    </a>
                </div>
            </div>
        </section>

        {{-- Kategori --}}
        <section id="kategori" class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-extrabold text-[#0B1930]">Kategori</h2>
                    <p class="text-xs text-[#57534E] mt-0.5">Pilih kategori produk makanan dan minuman dari toko lokal</p>
                </div>

                @if (request('category') || request('search') || request('shop'))
                    <a href="{{ route('home') }}"
                       class="inline-flex items-center gap-1.5 text-xs font-bold text-[#34547C] hover:text-[#0B1930]">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 6l12 12M18 6L6 18"/>
                        </svg>
                        Reset Filter
                    </a>
                @endif
            </div>

            <div class="flex gap-2.5 overflow-x-auto pb-2">
                <a href="{{ route('home', array_filter(['search' => request('search')])) }}"
                   class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-[12px] text-xs font-bold transition
                   {{ !request('category') || request('category') === 'all'
                       ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]'
                       : 'bg-white border border-[#E7E5E4] text-[#1F2937] hover:border-[#34547C]' }}">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                        <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                        <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                    </svg>
                    <span>Semua</span>
                </a>

                @foreach ($categories as $cat)
                    @php
                        $isActiveCategory = request('category') === $cat->slug;
                    @endphp
                    <a href="{{ route('home', array_filter(['category' => $cat->slug, 'search' => request('search'), 'shop' => request('shop')])) }}"
                       class="shrink-0 inline-flex items-center gap-2 px-4 py-2.5 rounded-[12px] text-xs font-bold transition
                       {{ $isActiveCategory
                           ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]'
                           : 'bg-white border border-[#E7E5E4] text-[#1F2937] hover:border-[#34547C]' }}">
                        <x-ui.category-icon :slug="$cat->slug" class="w-4 h-4 text-[#34547C]" />
                        <span>{{ $cat->name }}</span>
                        <span class="px-1.5 py-0.5 rounded bg-[#E3EAF3] text-[#0B1930] text-[10px] font-extrabold">
                            {{ $cat->products_count }}
                        </span>
                    </a>
                @endforeach
            </div>
        </section>

        {{-- Grid Produk: Rekomendasi untuk Anda --}}
        <section id="katalog" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-extrabold text-[#0B1930]">
                        @if (request('search'))
                            Hasil pencarian "{{ request('search') }}"
                        @elseif ($activeShop)
                            Produk dari {{ $activeShop->name }}
                        @else
                            Rekomendasi untuk Anda
                        @endif
                    </h2>
                    <p class="text-xs text-[#57534E] mt-0.5">
                        Menampilkan {{ $products->total() }} produk tersedia dari toko aktif
                    </p>
                </div>
            </div>

            @if ($products->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
                    @foreach ($products as $product)
                        <x-ui.product-card :product="$product" />
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <div class="pt-4">
                        {{ $products->links() }}
                    </div>
                @endif
            @else
                <x-ui.card class="text-center py-12">
                    <div class="w-14 h-14 mx-auto rounded-[12px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="11" cy="11" r="7"/>
                            <path stroke-linecap="round" d="M20 20l-3.5-3.5"/>
                        </svg>
                    </div>
                    <h3 class="mt-4 text-base font-bold text-[#1F2937]">Produk belum ditemukan</h3>
                    <p class="mt-1 text-sm text-[#57534E] max-w-md mx-auto">
                        Tidak ada produk yang cocok dengan filter atau kata kunci saat ini.
                    </p>
                    <div class="mt-5">
                        <x-ui.button :href="route('home')" variant="secondary" size="sm">
                            Lihat Semua Produk
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @endif
        </section>

    </div>
</x-app-layout>
