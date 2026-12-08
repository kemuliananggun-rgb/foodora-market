<x-app-layout title="Keranjang Belanja — Foodora Market">
    @php
        $quantityTotal = $cartItems->sum('quantity');
        $hasStockProblem = $cartItems->contains(function ($item) {
            return $item->quantity > $item->available_stock
                || !$item->product->is_active
                || $item->product->shop->status !== 'active';
        });
        $estimatedTotal = max(0, (int) $totalPrice - (int) $discountAmount);
    @endphp

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Keranjang Belanja</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Periksa produk pilihan Anda per toko dan gunakan voucher sebelum checkout.
                </p>
            </div>
            <x-ui.button :href="route('home')" variant="secondary" size="sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7"/>
                </svg>
                Lanjut Belanja
            </x-ui.button>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Tata Letak 2 Kolom (2/3 Konten, 1/3 Ringkasan) di atas 800px --}}
        <div class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">

            {{-- Kolom Kiri (2/3): Daftar Item per Toko --}}
            <div class="min-[800px]:col-span-8 space-y-5">
                @if ($cartItems->isEmpty())
                    <x-ui.card class="text-center py-14">
                        <div class="w-16 h-16 mx-auto rounded-[12px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                            <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l2.4 12h11.2L21 7H6"/>
                                <circle cx="9" cy="20" r="1.2"/>
                                <circle cx="18" cy="20" r="1.2"/>
                            </svg>
                        </div>
                        <h2 class="mt-4 text-lg font-extrabold text-[#0B1930]">Keranjang Anda masih kosong</h2>
                        <p class="mt-1 text-sm text-[#57534E] max-w-sm mx-auto">
                            Tambahkan makanan dan minuman dari toko pilihan untuk mulai berbelanja.
                        </p>
                        <div class="mt-6">
                            <x-ui.button :href="route('home')" variant="primary">
                                Jelajahi Produk
                            </x-ui.button>
                        </div>
                    </x-ui.card>
                @else
                    @foreach ($groupedCarts as $shopId => $items)
                        @php
                            $shop = $items->first()->product->shop;
                            $shopSubtotal = $items->sum(fn ($item) => $item->unit_price * $item->quantity);
                        @endphp

                        <x-ui.card :padded="false" class="overflow-hidden">
                            {{-- Header Toko --}}
                            <div class="px-5 py-4 bg-[#F5F7FA] border-b border-[#E7E5E4] flex items-center justify-between gap-3">
                                <a href="{{ route('shops.show', $shop) }}" class="flex items-center gap-3 group">
                                    <div class="w-9 h-9 rounded-[10px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center shrink-0">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                                        </svg>
                                    </div>
                                    <div>
                                        <h2 class="text-sm font-extrabold text-[#0B1930] group-hover:text-[#34547C]">
                                            {{ $shop->name }}
                                        </h2>
                                        <p class="text-xs text-[#57534E]">{{ $shop->city ?: 'Indonesia' }}</p>
                                    </div>
                                </a>

                                <span class="text-xs font-bold text-[#57534E]">
                                    Subtotal: <strong class="text-[#0B1930]">Rp{{ number_format($shopSubtotal, 0, ',', '.') }}</strong>
                                </span>
                            </div>

                            {{-- Daftar Produk Toko --}}
                            <div class="divide-y divide-[#E7E5E4]">
                                @foreach ($items as $item)
                                    @php
                                        $itemUnavailable = $item->quantity > $item->available_stock
                                            || !$item->product->is_active
                                            || $shop->status !== 'active';
                                    @endphp
                                    <div class="p-5 flex flex-col sm:flex-row gap-4 justify-between">
                                        <div class="flex gap-4 min-w-0">
                                            <a href="{{ route('products.show', $item->product->slug) }}"
                                               class="w-24 h-20 rounded-[10px] bg-[#E3EAF3] overflow-hidden shrink-0 border border-[#E7E5E4]">
                                                @if ($item->product->image)
                                                    <img src="{{ asset('storage/' . $item->product->image) }}"
                                                         alt="{{ $item->product->name }}"
                                                         class="w-full h-full object-cover">
                                                @else
                                                    <div class="w-full h-full flex items-center justify-center text-[#34547C]">
                                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                                                        </svg>
                                                    </div>
                                                @endif
                                            </a>

                                            <div class="min-w-0 space-y-1.5">
                                                <a href="{{ route('products.show', $item->product->slug) }}"
                                                   class="block text-sm font-bold text-[#1F2937] hover:text-[#0B1930] truncate">
                                                    {{ $item->product->name }}
                                                </a>

                                                <div class="flex flex-wrap items-center gap-2">
                                                    @if ($item->variant)
                                                        <x-ui.status-tag tone="neutral">{{ $item->variant->label }}</x-ui.status-tag>
                                                    @endif
                                                    <span class="text-xs text-[#57534E]">
                                                        Stok: {{ $item->available_stock }}
                                                    </span>
                                                </div>

                                                <p class="text-base font-extrabold text-[#0B1930]">
                                                    Rp{{ number_format($item->unit_price, 0, ',', '.') }}
                                                </p>

                                                @if ($itemUnavailable)
                                                    <x-ui.status-tag tone="danger">
                                                        Stok tidak mencukupi atau produk tidak aktif
                                                    </x-ui.status-tag>
                                                @endif
                                            </div>
                                        </div>

                                        {{-- Pengatur Jumlah & Hapus --}}
                                        <div class="flex sm:flex-col items-center sm:items-end justify-between gap-3 shrink-0">
                                            <form action="{{ route('cart.update', $item) }}" method="POST" class="inline-flex items-center border border-[#A8A29E] rounded-[10px] bg-white overflow-hidden">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                        name="quantity"
                                                        value="{{ max(1, $item->quantity - 1) }}"
                                                        @disabled($item->quantity <= 1)
                                                        aria-label="Kurangi jumlah"
                                                        class="w-9 h-9 flex items-center justify-center text-[#0B1930] font-bold hover:bg-[#EAF0F8] disabled:opacity-40">
                                                    -
                                                </button>
                                                <span class="w-10 text-center text-sm font-bold text-[#1F2937]">
                                                    {{ $item->quantity }}
                                                </span>
                                                <button type="submit"
                                                        name="quantity"
                                                        value="{{ $item->quantity + 1 }}"
                                                        @disabled($item->quantity >= $item->available_stock)
                                                        aria-label="Tambah jumlah"
                                                        class="w-9 h-9 flex items-center justify-center text-[#0B1930] font-bold hover:bg-[#EAF0F8] disabled:opacity-40">
                                                    +
                                                </button>
                                            </form>

                                            <div class="flex items-center gap-3">
                                                <span class="text-sm font-extrabold text-[#0B1930]">
                                                    Rp{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}
                                                </span>

                                                <form action="{{ route('cart.destroy', $item) }}" method="POST">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            aria-label="Hapus item"
                                                            class="p-2 rounded-lg text-[#57534E] hover:bg-[#FEE2E2] hover:text-[#991B1B] transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 6h18M8 6V4h8v2m-9 0l1 14h8l1-14"/>
                                                        </svg>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </x-ui.card>
                    @endforeach
                @endif
            </div>

            {{-- Kolom Kanan (1/3): Ringkasan Belanja & Voucher --}}
            <div class="min-[800px]:col-span-4 space-y-4 min-[800px]:sticky min-[800px]:top-24">
                <x-ui.card class="space-y-5">
                    <h2 class="text-base font-extrabold text-[#0B1930]">Ringkasan Belanja</h2>

                    {{-- Pilihan Voucher --}}
                    @if ($cartItems->isNotEmpty())
                        <div class="space-y-3 pt-3 border-t border-[#E7E5E4]">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-wider text-[#57534E]">
                                    Voucher Belanja
                                </span>
                                @if ($appliedVoucher)
                                    <form action="{{ route('cart.voucher.remove') }}" method="POST">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="text-xs font-bold text-[#991B1B] hover:underline">
                                            Lepas Voucher
                                        </button>
                                    </form>
                                @endif
                            </div>

                            @if ($appliedVoucher)
                                <div class="p-3 rounded-[10px] bg-[#DCFCE7] text-[#166534] text-xs font-semibold flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-extrabold">{{ $appliedVoucher->code }}</div>
                                        <div>{{ $appliedVoucher->summary_label }}</div>
                                    </div>
                                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                        <circle cx="12" cy="12" r="9"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.5 2.5 4.5-5"/>
                                    </svg>
                                </div>
                            @endif

                            <form action="{{ route('cart.voucher.apply') }}" method="POST" class="flex gap-2">
                                @csrf
                                <input type="text"
                                       name="voucher_code"
                                       value="{{ old('voucher_code', $appliedVoucher?->code) }}"
                                       placeholder="Masukkan kode voucher"
                                       class="foodora-input !min-h-[38px] text-xs uppercase">
                                <x-ui.button type="submit" variant="secondary" size="sm">
                                    Pakai
                                </x-ui.button>
                            </form>

                            @if ($availableVouchers->isNotEmpty())
                                <div class="space-y-1.5">
                                    <p class="text-[11px] font-semibold text-[#57534E]">Voucher tersedia:</p>
                                    <div class="space-y-1.5 max-h-44 overflow-y-auto pr-1">
                                        @foreach ($availableVouchers as $voucher)
                                            @php
                                                $eligible = $voucher->isAvailableFor((int) $totalPrice);
                                                $isSelected = $appliedVoucher && $appliedVoucher->id === $voucher->id;
                                            @endphp
                                            <form action="{{ route('cart.voucher.apply') }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="voucher_code" value="{{ $voucher->code }}">
                                                <button type="submit"
                                                        @disabled(!$eligible)
                                                        class="w-full text-left p-2.5 rounded-[10px] transition text-xs
                                                        {{ $isSelected
                                                            ? 'bg-[#EAF0F8] border-2 border-[#0B1930]'
                                                            : ($eligible
                                                                ? 'bg-[#F5F7FA] border border-[#E7E5E4] hover:border-[#34547C]'
                                                                : 'bg-[#F5F7FA] border border-[#E7E5E4] opacity-55 cursor-not-allowed') }}">
                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="font-extrabold text-[#0B1930]">{{ $voucher->code }}</span>
                                                        <span class="text-[11px] font-semibold text-[#34547C]">{{ $voucher->summary_label }}</span>
                                                    </div>
                                                    <p class="text-[11px] text-[#57534E] mt-0.5">
                                                        Min. belanja Rp{{ number_format($voucher->min_purchase, 0, ',', '.') }}
                                                    </p>
                                                </button>
                                            </form>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                        </div>
                    @endif

                    {{-- Rincian Harga --}}
                    <div class="space-y-2.5 pt-3 border-t border-[#E7E5E4] text-sm">
                        <div class="flex justify-between text-[#57534E]">
                            <span>Total harga ({{ $quantityTotal }} item)</span>
                            <span class="font-semibold text-[#1F2937]">
                                Rp{{ number_format($totalPrice, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($discountAmount > 0)
                            <div class="flex justify-between text-[#166534]">
                                <span>Diskon voucher</span>
                                <span class="font-bold">-Rp{{ number_format($discountAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between items-center pt-3 border-t border-[#E7E5E4]">
                            <span class="font-bold text-[#1F2937]">Estimasi Subtotal</span>
                            <span class="text-xl font-extrabold text-[#0B1930]">
                                Rp{{ number_format($estimatedTotal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    @if ($cartItems->isNotEmpty() && !$hasStockProblem)
                        <x-ui.button :href="route('checkout.index')" variant="primary" size="lg" class="w-full">
                            Checkout ({{ $quantityTotal }})
                        </x-ui.button>
                    @elseif ($hasStockProblem)
                        <x-ui.alert type="error" message="Perbaiki item yang stoknya tidak mencukupi sebelum checkout." />
                    @endif
                </x-ui.card>
            </div>
        </div>
    </div>
</x-app-layout>
