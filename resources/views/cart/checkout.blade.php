@php
    $primaryAddr = $addresses->first();
    $preferredOrder = ['bca', 'gopay', 'dana', 'qris', 'credit_card', 'bri', 'bni', 'ovo', 'cod'];
    $orderedChannels = collect($preferredOrder)
        ->filter(fn ($ch) => in_array($ch, $availableChannels, true))
        ->values()
        ->all();

    $defaultChannel = $orderedChannels[0] ?? 'cod';
    $defaultMethod = match ($defaultChannel) {
        'dana', 'gopay', 'ovo' => 'ewallet',
        'bca', 'bri', 'bni' => 'bank_transfer',
        'qris' => 'qris',
        'credit_card' => 'credit_card',
        default => 'cod',
    };

    $channelDetails = [
        'bca' => ['method' => 'bank_transfer', 'title' => 'Virtual Account BCA', 'desc' => 'Verifikasi otomatis via VA BCA', 'badge' => 'VA'],
        'gopay' => ['method' => 'ewallet', 'title' => 'GoPay', 'desc' => 'Bayar instan lewat aplikasi GoPay', 'badge' => 'E-Wallet'],
        'dana' => ['method' => 'ewallet', 'title' => 'DANA', 'desc' => 'Bayar langsung via saldo DANA', 'badge' => 'E-Wallet'],
        'qris' => ['method' => 'qris', 'title' => 'QRIS', 'desc' => 'Scan QR dari semua e-wallet & mobile banking', 'badge' => 'QRIS'],
        'credit_card' => ['method' => 'credit_card', 'title' => 'Kartu kredit/debit', 'desc' => 'Visa, Mastercard, dan JCB', 'badge' => 'Kartu'],
        'bri' => ['method' => 'bank_transfer', 'title' => 'Virtual Account BRI', 'desc' => 'BRIVA otomatis', 'badge' => 'VA'],
        'bni' => ['method' => 'bank_transfer', 'title' => 'Virtual Account BNI', 'desc' => 'Transfer VA BNI', 'badge' => 'VA'],
        'ovo' => ['method' => 'ewallet', 'title' => 'OVO', 'desc' => 'Pembayaran via OVO', 'badge' => 'E-Wallet'],
        'cod' => ['method' => 'cod', 'title' => 'Bayar di Tempat (COD)', 'desc' => 'Bayar tunai ke kurir saat pesanan tiba', 'badge' => 'COD'],
    ];
@endphp

<x-app-layout title="Checkout Pesanan — Foodora Market">
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endpush

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6"
         x-data="{
             paymentMethod: '{{ old('payment_method', $defaultMethod) }}',
             paymentChannel: '{{ old('payment_channel', $defaultChannel) }}',
             selectedAddrId: {{ $primaryAddr ? $primaryAddr->id : 'null' }},
             recipientName: @js(old('recipient_name', $primaryAddr ? $primaryAddr->recipient_name : Auth::user()->name)),
             recipientPhone: @js(old('recipient_phone', $primaryAddr ? $primaryAddr->recipient_phone : '')),
             shippingAddress: @js(old('shipping_address', $primaryAddr ? $primaryAddr->full_address : '')),
             selectPayment(method, channel) {
                 this.paymentMethod = method;
                 this.paymentChannel = channel;
             },
             getPaymentLabel() {
                 const labels = {
                     bca: 'Virtual Account BCA',
                     gopay: 'GoPay',
                     dana: 'DANA',
                     qris: 'QRIS',
                     credit_card: 'Kartu kredit/debit',
                     bri: 'Virtual Account BRI',
                     bni: 'Virtual Account BNI',
                     ovo: 'OVO',
                     cod: 'Bayar di Tempat (COD)'
                 };
                 return labels[this.paymentChannel] || 'Pilih Pembayaran';
             },
             async selectSavedAddress(addr) {
                 this.selectedAddrId = addr.id;
                 this.recipientName = addr.recipient_name;
                 this.recipientPhone = addr.recipient_phone;
                 this.shippingAddress = addr.full_address || '';
                 if (window.applyRegionCascade) {
                     await window.applyRegionCascade(addr.province, addr.city, addr.district, addr.village, addr.postal_code);
                 }
                 if (addr.latitude && addr.longitude && window.setCheckoutPin) {
                     window.setCheckoutPin(parseFloat(addr.latitude), parseFloat(addr.longitude), 16, true);
                 }
             }
         }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Checkout Pesanan</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Lengkapi alamat pengiriman dan pilih metode pembayaran Anda.
                </p>
            </div>
            <x-ui.button :href="route('cart.index')" variant="secondary" size="sm">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 12H5m7 7-7-7 7-7"/>
                </svg>
                Kembali ke Keranjang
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

        {{-- Form Voucher terpisah --}}
        <form id="checkout-voucher-apply-form" action="{{ route('cart.voucher.apply') }}" method="POST" class="hidden">
            @csrf
        </form>
        <form id="checkout-voucher-remove-form" action="{{ route('cart.voucher.remove') }}" method="POST" class="hidden">
            @csrf
            @method('DELETE')
        </form>

        <form action="{{ route('checkout.process') }}" method="POST" class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">
            @csrf
            <input type="hidden" name="payment_method" :value="paymentMethod">
            <input type="hidden" name="payment_channel" :value="paymentChannel">
            <input type="hidden" name="voucher_code" value="{{ $appliedVoucher?->code }}">

            {{-- Kolom Kiri (2/3) --}}
            <div class="min-[800px]:col-span-8 space-y-6">

                {{-- 1. Alamat Pengiriman --}}
                <x-ui.card class="space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E7E5E4]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-[10px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"/>
                                    <circle cx="12" cy="11" r="2"/>
                                </svg>
                            </div>
                            <h2 class="text-base font-extrabold text-[#0B1930]">Alamat Pengiriman</h2>
                        </div>

                        <div class="flex items-center gap-2">
                            <x-ui.button :href="route('profile.edit')" variant="outline" size="sm">
                                Kelola Alamat
                            </x-ui.button>
                            <button type="button" id="btn-gps"
                                    class="inline-flex items-center gap-1.5 min-h-[38px] px-3 rounded-[10px] bg-[#E3EAF3] text-[#0B1930] text-xs font-bold hover:bg-[#EAF0F8] transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3"/>
                                </svg>
                                Gunakan GPS
                            </button>
                        </div>
                    </div>

                    @if ($addresses->isNotEmpty())
                        <div class="space-y-2">
                            <span class="block text-xs font-bold uppercase tracking-wider text-[#57534E]">
                                Alamat Tersimpan
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                @foreach ($addresses as $addr)
                                    <button type="button"
                                            @click="selectSavedAddress({{ $addr->toJson() }})"
                                            :class="selectedAddrId === {{ $addr->id }}
                                                ? 'bg-[#EAF0F8] border-2 border-[#0B1930]'
                                                : 'bg-white border border-[#E7E5E4] hover:border-[#34547C]'"
                                            class="text-left p-3.5 rounded-[12px] transition space-y-1">
                                        <div class="flex items-center justify-between gap-2">
                                            <x-ui.status-tag tone="navy">{{ $addr->label }}</x-ui.status-tag>
                                            @if ($addr->is_primary)
                                                <x-ui.status-tag tone="success">Utama</x-ui.status-tag>
                                            @endif
                                        </div>
                                        <div class="text-xs font-bold text-[#1F2937] pt-1">
                                            {{ $addr->recipient_name }} ({{ $addr->recipient_phone }})
                                        </div>
                                        <div class="text-xs text-[#57534E] line-clamp-1">{{ $addr->full_address }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $addr->region_summary }}</div>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.field label="Nama Penerima" name="recipient_name">
                            <input type="text" name="recipient_name" id="recipient_name" x-model="recipientName" required class="foodora-input">
                        </x-ui.field>

                        <x-ui.field label="Nomor HP / WhatsApp" name="recipient_phone">
                            <input type="text" name="recipient_phone" id="recipient_phone" x-model="recipientPhone" placeholder="0812xxxxxxxx" required class="foodora-input">
                        </x-ui.field>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <x-ui.field label="Provinsi" name="shipping_province">
                            <select name="shipping_province" id="chk-province" required class="foodora-input capitalize">
                                <option value="">-- Pilih Provinsi --</option>
                            </select>
                        </x-ui.field>

                        <x-ui.field label="Kota / Kabupaten" name="shipping_city">
                            <select name="shipping_city" id="chk-city" required disabled class="foodora-input capitalize disabled:bg-[#F5F7FA] disabled:text-[#57534E]">
                                <option value="">-- Pilih Provinsi Dulu --</option>
                            </select>
                        </x-ui.field>

                        <x-ui.field label="Kecamatan" name="shipping_district">
                            <select name="shipping_district" id="chk-district" required disabled class="foodora-input capitalize disabled:bg-[#F5F7FA] disabled:text-[#57534E]">
                                <option value="">-- Pilih Kota/Kabupaten Dulu --</option>
                            </select>
                        </x-ui.field>

                        <x-ui.field label="Kelurahan / Desa" name="shipping_village">
                            <select name="shipping_village" id="chk-village" required disabled class="foodora-input capitalize disabled:bg-[#F5F7FA] disabled:text-[#57534E]">
                                <option value="">-- Pilih Kecamatan Dulu --</option>
                            </select>
                        </x-ui.field>
                    </div>

                    <div class="space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-semibold text-[#1F2937]">Titik Pin Lokasi Pengiriman</span>
                            <span id="chk-map-status" class="text-xs font-semibold text-[#34547C]"></span>
                        </div>
                        <div id="checkout-map" class="w-full h-64 rounded-[12px] border border-[#A8A29E] z-10"></div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[#57534E]">
                            <span id="chk-poi-count-text">Geser pin atau klik peta untuk menyesuaikan lokasi</span>
                            <span id="coord-display" class="font-mono font-semibold text-[#0B1930]">
                                {{ $primaryAddr && $primaryAddr->latitude ? number_format($primaryAddr->latitude, 4) . ', ' . number_format($primaryAddr->longitude, 4) : '3.5113, 98.6378' }}
                            </span>
                        </div>
                        <input type="hidden" name="latitude" id="lat-input" value="{{ $primaryAddr?->latitude ?? '3.5113000' }}">
                        <input type="hidden" name="longitude" id="lng-input" value="{{ $primaryAddr?->longitude ?? '98.6378000' }}">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <div class="sm:col-span-4">
                            <x-ui.field label="Kode Pos" name="shipping_postal_code">
                                <input type="text" name="shipping_postal_code" id="chk-postal" value="{{ old('shipping_postal_code', $primaryAddr?->postal_code ?? '') }}" placeholder="Contoh: 20141" required class="foodora-input">
                            </x-ui.field>
                        </div>
                        <div class="sm:col-span-8">
                            <x-ui.field label="Alamat Lengkap (Jalan, Nomor Rumah, Patokan)" name="shipping_address">
                                <input type="text" name="shipping_address" id="shipping_address" x-model="shippingAddress" required placeholder="Contoh: Jl. Merdeka No. 12" class="foodora-input">
                            </x-ui.field>
                        </div>
                    </div>
                </x-ui.card>

                {{-- 2. Daftar Pesanan per Toko --}}
                <x-ui.card class="space-y-4">
                    <div class="flex items-center gap-2.5 pb-3 border-b border-[#E7E5E4]">
                        <div class="w-9 h-9 rounded-[10px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4v10l-9 4-9-4V7zM3 7l9 5 9-5M12 12v9"/>
                            </svg>
                        </div>
                        <h2 class="text-base font-extrabold text-[#0B1930]">Daftar Pesanan per Toko</h2>
                    </div>

                    <div class="space-y-4">
                        @foreach ($groupedCarts as $shopId => $items)
                            @php $shop = $items->first()->product->shop; @endphp
                            <div class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#E7E5E4]">
                                    <div>
                                        <h3 class="text-sm font-extrabold text-[#0B1930]">{{ $shop->name }}</h3>
                                        <p class="text-xs text-[#57534E]">{{ $shop->city ?: 'Indonesia' }}</p>
                                    </div>
                                    <span class="text-xs font-semibold text-[#57534E]">{{ $items->count() }} item</span>
                                </div>

                                <div class="space-y-2.5">
                                    @foreach ($items as $item)
                                        <div class="flex items-center justify-between gap-3 text-sm">
                                            <div class="min-w-0">
                                                <span class="font-semibold text-[#1F2937]">{{ $item->product->name }}</span>
                                                @if ($item->variant)
                                                    <span class="ml-1.5 px-2 py-0.5 rounded bg-[#E3EAF3] text-[#0B1930] text-[11px] font-semibold">
                                                        {{ $item->variant->label }}
                                                    </span>
                                                @endif
                                                <span class="text-xs text-[#57534E] ml-1.5">x{{ $item->quantity }}</span>
                                            </div>
                                            <span class="font-bold text-[#0B1930] shrink-0">
                                                Rp{{ number_format($item->unit_price * $item->quantity, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- 3. Metode Pembayaran (Radio) --}}
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[#E7E5E4]">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-[10px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <rect x="3" y="5" width="18" height="14" rx="2"/>
                                    <path d="M3 10h18M7 15h4"/>
                                </svg>
                            </div>
                            <div>
                                <h2 class="text-base font-extrabold text-[#0B1930]">Metode Pembayaran</h2>
                                <p class="text-xs text-[#57534E]">Pilih metode pembayaran yang didukung toko pilihan Anda</p>
                            </div>
                        </div>
                        <x-ui.status-tag tone="neutral" x-text="getPaymentLabel()"></x-ui.status-tag>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3" role="radiogroup" aria-label="Metode Pembayaran">
                        @foreach ($orderedChannels as $channel)
                            @php $meta = $channelDetails[$channel] ?? null; @endphp
                            @if ($meta)
                                <label @click="selectPayment('{{ $meta['method'] }}', '{{ $channel }}')"
                                       :class="paymentChannel === '{{ $channel }}'
                                           ? 'bg-[#EAF0F8] border-2 border-[#0B1930]'
                                           : 'bg-white border border-[#E7E5E4] hover:border-[#34547C]'"
                                       class="cursor-pointer p-4 rounded-[12px] flex items-center justify-between gap-3 transition">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <input type="radio"
                                               name="payment_channel_radio"
                                               value="{{ $channel }}"
                                               :checked="paymentChannel === '{{ $channel }}'"
                                               class="w-4 h-4 text-[#0B1930] border-[#A8A29E] focus:ring-[#34547C]">
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-[#0B1930]">{{ $meta['title'] }}</div>
                                            <div class="text-xs text-[#57534E]">{{ $meta['desc'] }}</div>
                                        </div>
                                    </div>
                                    <x-ui.status-tag tone="neutral">{{ $meta['badge'] }}</x-ui.status-tag>
                                </label>
                            @endif
                        @endforeach
                    </div>
                </x-ui.card>
            </div>

            {{-- Kolom Kanan (1/3): Ringkasan Pembayaran --}}
            <div class="min-[800px]:col-span-4 space-y-4 min-[800px]:sticky min-[800px]:top-24">
                <x-ui.card class="space-y-5">
                    <h2 class="text-base font-extrabold text-[#0B1930] pb-3 border-b border-[#E7E5E4]">
                        Ringkasan Pembayaran
                    </h2>

                    {{-- Voucher di Checkout --}}
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between text-xs">
                            <span class="font-bold uppercase tracking-wider text-[#57534E]">Voucher</span>
                            @if ($appliedVoucher)
                                <button type="submit" form="checkout-voucher-remove-form" class="font-bold text-[#991B1B] hover:underline">
                                    Hapus
                                </button>
                            @endif
                        </div>

                        @if ($appliedVoucher)
                            <div class="p-3 rounded-[10px] bg-[#DCFCE7] text-[#166534] text-xs font-semibold">
                                <div class="font-extrabold">{{ $appliedVoucher->code }}</div>
                                <div>{{ $appliedVoucher->summary_label }}</div>
                            </div>
                        @else
                            <div class="flex gap-2">
                                <input type="text"
                                       name="voucher_code"
                                       form="checkout-voucher-apply-form"
                                       placeholder="Kode voucher"
                                       class="foodora-input !min-h-[38px] text-xs uppercase">
                                <x-ui.button type="submit" form="checkout-voucher-apply-form" variant="secondary" size="sm">
                                    Pakai
                                </x-ui.button>
                            </div>
                        @endif
                    </div>

                    {{-- Rincian Biaya: Subtotal & Total --}}
                    <div class="space-y-2.5 pt-3 border-t border-[#E7E5E4] text-sm">
                        <div class="flex justify-between text-[#57534E]">
                            <span>Subtotal</span>
                            <span class="font-semibold text-[#1F2937]">
                                Rp{{ number_format($subtotal, 0, ',', '.') }}
                            </span>
                        </div>

                        @if ($discountAmount > 0)
                            <div class="flex justify-between text-[#166534]">
                                <span>Diskon voucher</span>
                                <span class="font-bold">-Rp{{ number_format($discountAmount, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between items-center pt-3 border-t border-[#E7E5E4]">
                            <span class="font-bold text-[#1F2937]">Total</span>
                            <span class="text-xl font-extrabold text-[#0B1930]">
                                Rp{{ number_format($grandTotal, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    <div class="text-xs text-[#57534E] flex items-center justify-between pt-2 border-t border-[#E7E5E4]">
                        <span>Metode terpilih:</span>
                        <strong class="text-[#0B1930]" x-text="getPaymentLabel()"></strong>
                    </div>

                    <x-ui.button type="submit" variant="primary" size="lg" class="w-full">
                        <span x-text="paymentChannel === 'cod' ? 'Buat pesanan COD' : 'Bayar sekarang'">Bayar sekarang</span>
                    </x-ui.button>
                </x-ui.card>
            </div>
        </form>
    </div>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', async function () {
                const API_WILAYAH = 'https://www.emsifa.com/api-wilayah-indonesia/api';
                const provSelect = document.getElementById('chk-province');
                const citySelect = document.getElementById('chk-city');
                const distSelect = document.getElementById('chk-district');
                const villSelect = document.getElementById('chk-village');
                const postalInput = document.getElementById('chk-postal');

                const MEDAN_TUNTUNGAN_EXACT = {
                    'tanjung selamat': { postal: '20134', lat: 3.5326, lng: 98.6094, label: 'Jl. Flamboyan Raya, Tanjung Selamat' },
                    'simalingkar b': { postal: '20135', lat: 3.4988, lng: 98.6348, label: 'Simalingkar B, Medan Tuntungan' },
                    'simpang selayang': { postal: '20135', lat: 3.5288, lng: 98.6258, label: 'Jl. Jamin Ginting, Simpang Selayang' },
                    'kemenangan tani': { postal: '20136', lat: 3.5212, lng: 98.6214, label: 'Jl. Bunga Lau, Kemenangan Tani' },
                    'lau cih': { postal: '20136', lat: 3.5052, lng: 98.6138, label: 'Lau Cih, Medan Tuntungan' },
                    'laucih': { postal: '20136', lat: 3.5052, lng: 98.6138, label: 'Lau Cih, Medan Tuntungan' },
                    'namo gajah': { postal: '20136', lat: 3.4968, lng: 98.6192, label: 'Namo Gajah, Medan Tuntungan' },
                    'namu gajah': { postal: '20136', lat: 3.4968, lng: 98.6192, label: 'Namo Gajah, Medan Tuntungan' },
                    'sidomulyo': { postal: '20137', lat: 3.5138, lng: 98.6188, label: 'Sidomulyo, Medan Tuntungan' },
                    'ladang bambu': { postal: '20138', lat: 3.4918, lng: 98.6278, label: 'Ladang Bambu, Medan Tuntungan' },
                    'baru ladang bambu': { postal: '20138', lat: 3.4918, lng: 98.6278, label: 'Ladang Bambu, Medan Tuntungan' },
                    'mangga': { postal: '20141', lat: 3.5113, lng: 98.6378, label: 'Jl. Tembakau Raya, Perumnas Simalingkar' }
                };

                const initLat = {{ $primaryAddr?->latitude ?? 3.5113000 }};
                const initLng = {{ $primaryAddr?->longitude ?? 98.6378000 }};

                const map = L.map('checkout-map').setView([initLat, initLng], 16);
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                }).addTo(map);

                const mainPinIcon = L.divIcon({
                    className: 'custom-main-pin',
                    html: `<div style="background:#0B1930;width:28px;height:28px;border-radius:50% 50% 50% 0;transform:rotate(-45deg);border:3px solid white;box-shadow:0 3px 8px rgba(0,0,0,0.4);"></div>`,
                    iconSize: [28, 28],
                    iconAnchor: [14, 28]
                });

                const marker = L.marker([initLat, initLng], { draggable: true, icon: mainPinIcon, zIndexOffset: 1000 }).addTo(map);

                function formatLabel(str) {
                    return String(str || '')
                        .trim()
                        .toLowerCase()
                        .split(/\s+/)
                        .map(w => w.charAt(0).toUpperCase() + w.slice(1))
                        .join(' ');
                }

                window.setCheckoutPin = function (lat, lng, zoomLevel = null) {
                    if (zoomLevel) map.flyTo([lat, lng], zoomLevel);
                    marker.setLatLng([lat, lng]);
                    document.getElementById('lat-input').value = lat.toFixed(7);
                    document.getElementById('lng-input').value = lng.toFixed(7);
                    document.getElementById('coord-display').textContent = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
                };

                marker.on('dragend', function () {
                    const pos = marker.getLatLng();
                    window.setCheckoutPin(pos.lat, pos.lng);
                });

                map.on('click', function (e) {
                    window.setCheckoutPin(e.latlng.lat, e.latlng.lng);
                });

                const btnGps = document.getElementById('btn-gps');
                if (btnGps && navigator.geolocation) {
                    btnGps.addEventListener('click', function () {
                        const statusEl = document.getElementById('chk-map-status');
                        statusEl.textContent = 'Mencari lokasi GPS...';
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                window.setCheckoutPin(pos.coords.latitude, pos.coords.longitude, 17);
                                statusEl.textContent = 'Lokasi GPS ditemukan';
                            },
                            () => {
                                statusEl.textContent = 'Gagal mengakses GPS';
                            }
                        );
                    });
                }

                async function autoFillPostalCode(villName, distName) {
                    const key = villName.toLowerCase().trim();
                    const distKey = distName.toLowerCase().trim();
                    if (distKey.includes('medan tuntungan') && MEDAN_TUNTUNGAN_EXACT[key]) {
                        postalInput.value = MEDAN_TUNTUNGAN_EXACT[key].postal;
                        return postalInput.value;
                    }
                    try {
                        const res = await fetch(`https://kodepos.vercel.app/search?q=${encodeURIComponent(`${villName} ${distName}`)}`);
                        const json = await res.json();
                        if (json?.data?.length > 0) {
                            const match = json.data.find(d => d.village.toLowerCase().includes(key)) || json.data[0];
                            if (match?.code) postalInput.value = match.code;
                        }
                    } catch (e) {}
                    return postalInput.value;
                }

                async function flyWhenAllFourSelected() {
                    const prov = provSelect.value;
                    const city = citySelect.value;
                    const dist = distSelect.value;
                    const vill = villSelect.value;
                    if (!prov || !city || !dist || !vill) return;

                    const statusEl = document.getElementById('chk-map-status');
                    const key = vill.toLowerCase().trim();
                    const distKey = dist.toLowerCase().trim();

                    if (distKey.includes('medan tuntungan') && MEDAN_TUNTUNGAN_EXACT[key]) {
                        const exact = MEDAN_TUNTUNGAN_EXACT[key];
                        window.setCheckoutPin(exact.lat, exact.lng, 16);
                        statusEl.textContent = exact.label;
                        return;
                    }

                    try {
                        statusEl.textContent = 'Menyesuaikan titik peta...';
                        const q = encodeURIComponent(`${vill}, ${dist}, ${city}, ${prov}, Indonesia`);
                        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${q}`);
                        const data = await res.json();
                        if (data?.length > 0) {
                            window.setCheckoutPin(parseFloat(data[0].lat), parseFloat(data[0].lon), 15);
                            statusEl.textContent = `${vill}, ${dist}`;
                        } else {
                            statusEl.textContent = '';
                        }
                    } catch (e) {
                        statusEl.textContent = '';
                    }
                }

                async function loadProvinces() {
                    try {
                        const res = await fetch(`${API_WILAYAH}/provinces.json`);
                        const list = await res.json();
                        provSelect.innerHTML = '<option value="">-- Pilih Provinsi --</option>';
                        list.forEach(item => {
                            const label = formatLabel(item.name);
                            const opt = new Option(label, label);
                            opt.dataset.id = item.id;
                            provSelect.add(opt);
                        });
                    } catch (e) {}
                }

                async function loadCities(provId) {
                    citySelect.disabled = true;
                    distSelect.disabled = true;
                    villSelect.disabled = true;
                    citySelect.innerHTML = '<option value="">Memuat...</option>';
                    distSelect.innerHTML = '<option value="">-- Pilih Kota/Kabupaten Dulu --</option>';
                    villSelect.innerHTML = '<option value="">-- Pilih Kecamatan Dulu --</option>';
                    if (!provId) return;

                    const res = await fetch(`${API_WILAYAH}/regencies/${provId}.json`);
                    const list = await res.json();
                    citySelect.innerHTML = '<option value="">-- Pilih Kota / Kabupaten --</option>';
                    list.forEach(item => {
                        const label = formatLabel(item.name);
                        const opt = new Option(label, label);
                        opt.dataset.id = item.id;
                        citySelect.add(opt);
                    });
                    citySelect.disabled = false;
                }

                async function loadDistricts(cityId) {
                    distSelect.disabled = true;
                    villSelect.disabled = true;
                    distSelect.innerHTML = '<option value="">Memuat...</option>';
                    villSelect.innerHTML = '<option value="">-- Pilih Kecamatan Dulu --</option>';
                    if (!cityId) return;

                    const res = await fetch(`${API_WILAYAH}/districts/${cityId}.json`);
                    const list = await res.json();
                    distSelect.innerHTML = '<option value="">-- Pilih Kecamatan --</option>';
                    list.forEach(item => {
                        const label = formatLabel(item.name);
                        const opt = new Option(label, label);
                        opt.dataset.id = item.id;
                        distSelect.add(opt);
                    });
                    distSelect.disabled = false;
                }

                async function loadVillages(distId) {
                    villSelect.disabled = true;
                    villSelect.innerHTML = '<option value="">Memuat...</option>';
                    if (!distId) return;

                    const res = await fetch(`${API_WILAYAH}/villages/${distId}.json`);
                    const list = await res.json();
                    villSelect.innerHTML = '<option value="">-- Pilih Kelurahan / Desa --</option>';
                    list.forEach(item => {
                        const label = formatLabel(item.name);
                        const opt = new Option(label, label);
                        opt.dataset.id = item.id;
                        villSelect.add(opt);
                    });
                    villSelect.disabled = false;
                }

                provSelect.addEventListener('change', () => loadCities(provSelect.selectedOptions[0]?.dataset.id));
                citySelect.addEventListener('change', () => loadDistricts(citySelect.selectedOptions[0]?.dataset.id));
                distSelect.addEventListener('change', () => loadVillages(distSelect.selectedOptions[0]?.dataset.id));
                villSelect.addEventListener('change', async () => {
                    if (villSelect.value) {
                        await autoFillPostalCode(villSelect.value, distSelect.value);
                        await flyWhenAllFourSelected();
                    }
                });

                function selectOptionByText(selectEl, targetText) {
                    if (!targetText) return null;
                    const needle = targetText.toLowerCase().trim();
                    for (const opt of selectEl.options) {
                        if (opt.value.toLowerCase().trim() === needle) {
                            selectEl.value = opt.value;
                            return opt.dataset.id;
                        }
                    }
                    return null;
                }

                window.applyRegionCascade = async function (prov, city, dist, vill, postal) {
                    const provId = selectOptionByText(provSelect, prov);
                    if (provId) {
                        await loadCities(provId);
                        const cityId = selectOptionByText(citySelect, city);
                        if (cityId) {
                            await loadDistricts(cityId);
                            const distId = selectOptionByText(distSelect, dist);
                            if (distId) {
                                await loadVillages(distId);
                                selectOptionByText(villSelect, vill);
                            }
                        }
                    }
                    if (postal) postalInput.value = postal;
                };

                await loadProvinces();

                const initProv = @js(old('shipping_province', $primaryAddr?->province ?? ''));
                const initCity = @js(old('shipping_city', $primaryAddr?->city ?? ''));
                const initDist = @js(old('shipping_district', $primaryAddr?->district ?? ''));
                const initVill = @js(old('shipping_village', $primaryAddr?->village ?? ''));
                const initPostal = @js(old('shipping_postal_code', $primaryAddr?->postal_code ?? ''));

                if (initProv) {
                    await window.applyRegionCascade(initProv, initCity, initDist, initVill, initPostal);
                }
            });
        </script>
    @endpush
</x-app-layout>