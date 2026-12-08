@php
    $galleryImages = collect($product->all_images ?? [])
        ->filter()
        ->map(fn ($path) => str_starts_with((string) $path, 'http') ? $path : asset('storage/' . ltrim((string) $path, '/')))
        ->values()
        ->all();

    if (empty($galleryImages) && !empty($product->image)) {
        $galleryImages = [str_starts_with((string) $product->image, 'http') ? $product->image : asset('storage/' . ltrim((string) $product->image, '/'))];
    }

    $firstVariant = $product->variants->first();
    $initialVariantId = $firstVariant?->id;
    $initialPrice = (int) ($firstVariant?->price ?? $product->price ?? 0);
    $initialStock = (int) ($firstVariant?->stock ?? $product->stock ?? 0);

    $productState = [
        'selectedVariantId' => $initialVariantId,
        'selectedPrice' => $initialPrice,
        'selectedStock' => $initialStock,
        'qty' => 1,
        'images' => $galleryImages,
        'activePhoto' => 0,
    ];
@endphp

<x-app-layout :title="$product->name . ' — Foodora Market'">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        {{-- Breadcrumb --}}
        <nav class="flex items-center gap-2 text-xs font-medium text-[#57534E]">
            <a href="{{ route('home') }}" class="hover:text-[#0B1930]">Beranda</a>
            <span>/</span>
            @if ($product->category)
                <a href="{{ route('home', ['category' => $product->category->slug]) }}" class="hover:text-[#0B1930]">
                    {{ $product->category->name }}
                </a>
                <span>/</span>
            @endif
            <span class="text-[#1F2937] font-semibold truncate">{{ $product->name }}</span>
        </nav>

        @if (session('status'))
            <x-ui.alert type="success" :message="session('status')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Kartu Utama Produk: Foto di kiri, Info & Aksi di kanan --}}
        <div x-data="{
                ...{{ \Illuminate\Support\Js::from($productState) }},
                formatRupiah(value) {
                    return Number(value || 0).toLocaleString('id-ID');
                },
                pickVariant(id, price, stock) {
                    this.selectedVariantId = id;
                    this.selectedPrice = Number(price || 0);
                    this.selectedStock = Number(stock || 0);
                    if (this.qty > this.selectedStock) {
                        this.qty = Math.max(1, this.selectedStock);
                    }
                },
                decreaseQty() {
                    if (this.qty > 1) {
                        this.qty--;
                    }
                },
                increaseQty() {
                    if (this.qty < this.selectedStock) {
                        this.qty++;
                    }
                },
                nextPhoto() {
                    if (this.images.length > 1) {
                        this.activePhoto = (this.activePhoto + 1) % this.images.length;
                    }
                },
                previousPhoto() {
                    if (this.images.length > 1) {
                        this.activePhoto = (this.activePhoto - 1 + this.images.length) % this.images.length;
                    }
                }
            }">
            <x-ui.card class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6">

                {{-- Galeri Foto Kiri --}}
                <div class="min-[800px]:col-span-5 space-y-3">
                    <div class="relative aspect-square w-full rounded-[12px] bg-[#E3EAF3] border border-[#E7E5E4] overflow-hidden">
                        <template x-if="images.length > 0">
                            <img :src="images[activePhoto]"
                                 alt="{{ $product->name }}"
                                 class="w-full h-full object-cover">
                        </template>

                        <template x-if="images.length === 0">
                            <div class="w-full h-full flex flex-col items-center justify-center text-[#34547C] gap-2">
                                <svg class="w-12 h-12" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                                </svg>
                                <span class="text-xs font-semibold">Belum ada foto produk</span>
                            </div>
                        </template>

                        <button type="button"
                                x-show="images.length > 1"
                                @click="previousPhoto()"
                                aria-label="Foto sebelumnya"
                                class="absolute left-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 border border-[#E7E5E4] text-[#0B1930] flex items-center justify-center hover:bg-white transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"/>
                            </svg>
                        </button>

                        <button type="button"
                                x-show="images.length > 1"
                                @click="nextPhoto()"
                                aria-label="Foto berikutnya"
                                class="absolute right-3 top-1/2 -translate-y-1/2 w-9 h-9 rounded-full bg-white/95 border border-[#E7E5E4] text-[#0B1930] flex items-center justify-center hover:bg-white transition">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 18l6-6-6-6"/>
                            </svg>
                        </button>
                    </div>

                    <div x-show="images.length > 1" class="flex gap-2 overflow-x-auto pb-1">
                        <template x-for="(photo, index) in images" :key="index">
                            <button type="button"
                                    @click="activePhoto = index"
                                    class="shrink-0 w-16 h-16 rounded-[10px] overflow-hidden bg-[#E3EAF3] transition"
                                    :class="activePhoto === index ? 'border-2 border-[#0B1930] bg-[#EAF0F8]' : 'border border-[#E7E5E4] opacity-80 hover:opacity-100'">
                                <img :src="photo" alt="Thumbnail" class="w-full h-full object-cover">
                            </button>
                        </template>
                    </div>
                </div>

                {{-- Informasi & Form Pembelian Kanan --}}
                <div class="min-[800px]:col-span-7 flex flex-col justify-between gap-6">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-center gap-2">
                            @if ($product->category)
                                <x-ui.status-tag tone="neutral">{{ $product->category->name }}</x-ui.status-tag>
                            @endif
                            <span class="text-xs text-[#57534E]">
                                Berat: {{ $product->weight ?? 0 }} {{ $product->weight_unit ?? 'gram' }}
                            </span>
                        </div>

                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#0B1930] leading-tight">
                            {{ $product->name }}
                        </h1>

                        {{-- Rating & Jumlah Terjual --}}
                        <div class="flex flex-wrap items-center gap-4 text-sm text-[#57534E]">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-[#1F2937]">
                                <svg class="w-4 h-4 text-[#0B1930]" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                </svg>
                                {{ $totalReviews > 0 ? number_format($averageRating, 1) : 'Belum ada rating' }}
                                @if ($totalReviews > 0)
                                    <span class="text-[#57534E] font-normal">({{ $totalReviews }} ulasan)</span>
                                @endif
                            </span>

                            <span class="text-[#E7E5E4]">|</span>

                            <span class="font-medium">
                                Terjual <strong class="text-[#1F2937]">{{ number_format($soldCount, 0, ',', '.') }}</strong>
                            </span>
                        </div>

                        {{-- Harga Besar --}}
                        <div class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4]">
                            <div class="text-3xl font-extrabold text-[#0B1930]">
                                Rp<span x-text="formatRupiah(selectedPrice)">{{ number_format($initialPrice, 0, ',', '.') }}</span>
                            </div>
                        </div>

                        {{-- Pilihan Varian --}}
                        @if ($product->variants->isNotEmpty())
                            <div class="space-y-2">
                                <label class="block text-xs font-bold uppercase tracking-wider text-[#57534E]">
                                    Pilihan Varian
                                </label>
                                <div class="flex flex-wrap gap-2">
                                    @foreach ($product->variants as $variant)
                                        <button type="button"
                                                @click="pickVariant({{ (int) $variant->id }}, {{ (int) $variant->price }}, {{ (int) $variant->stock }})"
                                                :class="selectedVariantId === {{ (int) $variant->id }}
                                                    ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]'
                                                    : 'bg-white border border-[#E7E5E4] text-[#1F2937] hover:border-[#34547C]'"
                                                class="px-3.5 py-2 rounded-[10px] text-xs font-bold transition">
                                            {{ $variant->label }}
                                            <span class="text-[11px] font-medium text-[#57534E]">
                                                (Stok {{ $variant->stock }})
                                            </span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    {{-- Form Jumlah, + Keranjang, dan Beli Sekarang --}}
                    <div class="pt-4 border-t border-[#E7E5E4]">
                        @auth
                            @if (!Auth::user()->hasRole('admin') && (int) Auth::id() !== (int) $product->shop->user_id)
                                <form action="{{ route('cart.store', $product) }}" method="POST" class="space-y-4">
                                    @csrf
                                    <input type="hidden" name="product_variant_id" :value="selectedVariantId ?? ''">

                                    <div class="flex flex-wrap items-center gap-4">
                                        <span class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Jumlah</span>

                                        <div class="inline-flex items-center border border-[#A8A29E] rounded-[10px] bg-white overflow-hidden">
                                            <button type="button"
                                                    @click="decreaseQty()"
                                                    aria-label="Kurangi jumlah"
                                                    class="w-10 h-10 flex items-center justify-center text-[#0B1930] font-bold hover:bg-[#EAF0F8] transition">
                                                -
                                            </button>
                                            <input type="number"
                                                   name="quantity"
                                                   x-model.number="qty"
                                                   min="1"
                                                   :max="selectedStock"
                                                   class="w-14 h-10 text-center border-0 focus:ring-0 text-sm font-bold text-[#1F2937]">
                                            <button type="button"
                                                    @click="increaseQty()"
                                                    aria-label="Tambah jumlah"
                                                    class="w-10 h-10 flex items-center justify-center text-[#0B1930] font-bold hover:bg-[#EAF0F8] transition">
                                                +
                                            </button>
                                        </div>

                                        <span class="text-xs font-medium" :class="selectedStock > 0 ? 'text-[#57534E]' : 'text-[#991B1B] font-bold'">
                                            Stok tersedia: <strong x-text="selectedStock">{{ $initialStock }}</strong>
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <x-ui.button type="submit"
                                                     variant="secondary"
                                                     size="lg"
                                                     x-bind:disabled="selectedStock < 1 || qty < 1 || qty > selectedStock">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12h11.2L21 7H6"/>
                                                <path stroke-linecap="round" d="M12 10v4m-2-2h4"/>
                                            </svg>
                                            <span x-text="selectedStock > 0 ? '+ Keranjang' : 'Stok Habis'">+ Keranjang</span>
                                        </x-ui.button>

                                        <x-ui.button type="submit"
                                                     name="buy_now"
                                                     value="1"
                                                     variant="primary"
                                                     size="lg"
                                                     x-bind:disabled="selectedStock < 1 || qty < 1 || qty > selectedStock">
                                            <span>Beli sekarang</span>
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                                            </svg>
                                        </x-ui.button>
                                    </div>
                                </form>
                            @elseif ((int) Auth::id() === (int) $product->shop->user_id)
                                <x-ui.alert type="info" message="Ini adalah produk dari toko Anda sendiri." />
                            @endif
                        @else
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.button :href="route('login')" variant="secondary" size="lg">
                                    + Keranjang
                                </x-ui.button>
                                <x-ui.button :href="route('login')" variant="primary" size="lg">
                                    Beli sekarang
                                </x-ui.button>
                            </div>
                        @endauth
                    </div>
                </div>
            </x-ui.card>
        </div>

        {{-- Kartu Info Toko --}}
        <x-ui.card class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-[12px] bg-[#E3EAF3] text-[#0B1930] font-extrabold flex items-center justify-center overflow-hidden shrink-0 border border-[#E7E5E4]">
                    @if ($product->shop->logo)
                        <img src="{{ asset('storage/' . $product->shop->logo) }}" alt="{{ $product->shop->name }}" class="w-full h-full object-cover">
                    @else
                        <span>{{ strtoupper(mb_substr($product->shop->name, 0, 2)) }}</span>
                    @endif
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-[#0B1930]">{{ $product->shop->name }}</h2>
                    <p class="text-xs text-[#57534E] flex items-center gap-1.5 mt-1">
                        <svg class="w-3.5 h-3.5 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"/>
                            <circle cx="12" cy="11" r="2"/>
                        </svg>
                        <span>{{ $product->shop->city ?: 'Indonesia' }}</span>
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <x-ui.button :href="route('shops.show', $product->shop)" variant="secondary" size="sm">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                    </svg>
                    Kunjungi toko
                </x-ui.button>

                @auth
                    @if (!Auth::user()->hasRole('admin') && (int) Auth::id() !== (int) $product->shop->user_id)
                        <x-ui.button :href="route('chats.vendor', $product->shop)" variant="primary" size="sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z"/>
                            </svg>
                            Chat
                        </x-ui.button>
                    @endif
                @else
                    <x-ui.button :href="route('login')" variant="primary" size="sm">
                        Chat
                    </x-ui.button>
                @endauth
            </div>
        </x-ui.card>

        {{-- Deskripsi & Ulasan --}}
        <div class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">
            <x-ui.card class="min-[800px]:col-span-5 space-y-3">
                <h2 class="text-base font-extrabold text-[#0B1930]">Deskripsi Produk</h2>
                <div class="text-sm text-[#1F2937] leading-relaxed whitespace-pre-line">
                    {{ $product->description ?: 'Belum ada deskripsi tambahan untuk produk ini.' }}
                </div>
            </x-ui.card>

            <x-ui.card class="min-[800px]:col-span-7 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-extrabold text-[#0B1930]">Ulasan Pembeli</h2>
                        <p class="text-xs text-[#57534E] mt-0.5">{{ $totalReviews }} ulasan tercatat</p>
                    </div>
                    @if ($totalReviews > 0)
                        <x-ui.status-tag tone="neutral">
                            Rating {{ number_format($averageRating, 1) }} / 5.0
                        </x-ui.status-tag>
                    @endif
                </div>

                @if ($product->reviews->isNotEmpty())
                    <div class="divide-y divide-[#E7E5E4]">
                        @foreach ($product->reviews as $review)
                            <div class="py-3.5 first:pt-0 last:pb-0 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-sm font-bold text-[#1F2937]">
                                        {{ $review->user?->name ?? 'Pelanggan' }}
                                    </span>
                                    <div class="flex items-center gap-0.5 text-[#0B1930]" aria-label="Rating {{ $review->rating }} dari 5">
                                        @for ($i = 1; $i <= 5; $i++)
                                            <svg class="w-3.5 h-3.5 {{ $i <= $review->rating ? 'text-[#0B1930]' : 'text-[#E7E5E4]' }}" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                            </svg>
                                        @endfor
                                    </div>
                                </div>
                                @if ($review->comment)
                                    <p class="text-sm text-[#57534E]">{{ $review->comment }}</p>
                                @endif
                                @if ($review->image)
                                    <img src="{{ asset('storage/' . $review->image) }}" alt="Foto ulasan" class="w-20 h-20 object-cover rounded-lg border border-[#E7E5E4] mt-2">
                                @endif
                                @if ($review->seller_reply)
                                    <div class="bg-[#F8FAFC] border-l-4 border-[#0B1930] p-2.5 rounded-r-[8px] text-xs text-[#1F2937]">
                                        <span class="font-extrabold text-[#0B1930]">Balasan Penjual:</span>
                                        <span>{{ $review->seller_reply }}</span>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-[#57534E]">Belum ada ulasan untuk produk ini.</p>
                @endif
            </x-ui.card>
        </div>

        {{-- Produk Serupa --}}
        @if ($relatedProducts->isNotEmpty())
            <section class="space-y-4 pt-2">
                <h2 class="text-lg font-extrabold text-[#0B1930]">Produk Serupa</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
                    @foreach ($relatedProducts as $related)
                        <x-ui.product-card :product="$related" />
                    @endforeach
                </div>
            </section>
        @endif

    </div>
</x-app-layout>