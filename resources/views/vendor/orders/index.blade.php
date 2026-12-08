
<x-app-layout>

    <x-slot name="header">

        <div class="flex items-center justify-between">

            <div>
                <h2 class="font-bold text-xl text-gray-900 leading-tight">
                    📬 Pesanan Masuk — {{ $shop->name }}
                </h2>

                <p class="text-xs text-gray-500 mt-0.5">
                    Proses pesanan pembeli, lihat titik lokasi pengantaran,
                    dan input nomor resi
                </p>
            </div>

            <a
                href="{{ route('vendor.products.index') }}"
                class="text-sm font-bold text-emerald-600 hover:underline">

                ← Kembali ke Produk Toko

            </a>

        </div>

    </x-slot>

    <div class="py-10">

        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8 space-y-6">

            {{-- NOTIFIKASI BERHASIL --}}

            @if (session('success'))

                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-700 rounded-2xl text-sm font-semibold">

                    ✅ {{ session('success') }}

                </div>

            @endif

            {{-- NOTIFIKASI ERROR --}}

            @if (session('error'))

                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-sm font-semibold">

                    ⚠️ {{ session('error') }}

                </div>

            @endif

            {{-- VALIDASI --}}

            @if ($errors->any())

                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-2xl text-sm">

                    <ul class="list-disc pl-5">

                        @foreach ($errors->all() as $error)

                            <li>{{ $error }}</li>

                        @endforeach

                    </ul>

                </div>

            @endif

            {{-- DAFTAR PESANAN --}}

            @forelse ($shopOrders as $shopOrder)

                <div class="bg-white rounded-2xl border border-gray-200/80 shadow-sm p-6 space-y-4">

                    {{-- HEADER PESANAN --}}

                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b pb-4">

                        <div class="space-y-2">

                            <div class="flex flex-wrap items-center gap-2">

                                <span class="font-extrabold text-gray-900">

                                    {{ $shopOrder->sub_invoice }}

                                </span>

                                {{-- METODE PEMBAYARAN --}}

                                @if ($shopOrder->order->payment_method === 'cod')

                                    <span class="px-2.5 py-0.5 text-xs font-extrabold rounded-full bg-purple-100 text-purple-800">

                                        💵 COD

                                    </span>

                                @else

                                    <span class="px-2.5 py-0.5 text-xs font-extrabold rounded-full bg-teal-100 text-teal-800">

                                        💳 Online

                                    </span>

                                @endif

                                {{-- STATUS PESANAN --}}

                                @if ($shopOrder->status === 'pending_payment')

                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-amber-100 text-amber-800">

                                        Menunggu Pembayaran Pembeli

                                    </span>

                                @elseif ($shopOrder->status === 'processing')

                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-blue-100 text-blue-800">

                                        Perlu Dikirim / Diantar

                                    </span>

                                @elseif ($shopOrder->status === 'shipped')

                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-indigo-100 text-indigo-800">

                                        🚚 Sedang Diantar

                                    </span>

                                @elseif ($shopOrder->status === 'completed')

                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">

                                        🎉 Selesai Diterima

                                    </span>

                                @else

                                    <span class="px-2.5 py-0.5 text-xs font-bold rounded-full bg-gray-100 text-gray-700">

                                        {{ ucfirst(str_replace('_', ' ', $shopOrder->status)) }}

                                    </span>

                                @endif

                            </div>

                            {{-- PEMBELI --}}

                            <p class="text-xs text-gray-500">

                                Pembeli:

                                <strong>
                                    {{ $shopOrder->order->recipient_name }}
                                </strong>

                                ({{ $shopOrder->order->recipient_phone }})

                            </p>

                            {{-- ALAMAT --}}

                            <p class="text-xs text-gray-700 font-semibold">

                                Alamat:
                                {{ $shopOrder->order->shipping_address }}

                            </p>

                            {{-- WILAYAH --}}

                            <p class="text-[11px] text-gray-500">

                                Wilayah:

                                {{ implode(', ', array_filter([

                                    $shopOrder->order->shipping_district
                                        ? 'Kec. ' . $shopOrder->order->shipping_district
                                        : null,

                                    $shopOrder->order->shipping_city,

                                    $shopOrder->order->shipping_province,

                                    $shopOrder->order->shipping_postal_code,

                                ])) }}

                            </p>

                            {{-- LOKASI MAPS --}}

                            @if (
                                $shopOrder->order->latitude !== null &&
                                $shopOrder->order->longitude !== null
                            )

                                <a
                                    href="https://www.google.com/maps?q={{ $shopOrder->order->latitude }},{{ $shopOrder->order->longitude }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 mt-1 text-xs font-bold text-emerald-600 hover:underline">

                                    📍 Buka Titik Lokasi Pembeli di Maps ↗

                                </a>

                            @endif

                        </div>

                        {{-- TOTAL PENDAPATAN TOKO --}}

                        <div class="text-left md:text-right">

                            <div class="text-xs text-gray-500">
                                Total Pendapatan Toko
                            </div>

                            <div class="text-lg font-extrabold text-emerald-600">

                                Rp {{ number_format(
                                    $shopOrder->subtotal +
                                    $shopOrder->shipping_cost,
                                    0,
                                    ',',
                                    '.'
                                ) }}

                            </div>

                        </div>

                    </div>

                    {{-- DETAIL PRODUK --}}

                    <div class="space-y-2 text-sm">

                        @foreach ($shopOrder->items as $item)

                            <div class="flex justify-between gap-3">

                                <span class="text-gray-700">

                                    {{ $item->product_name }}

                                    @if ($item->variant_label)

                                        <span class="text-xs px-2 py-0.5 bg-gray-100 rounded text-gray-600 ml-1">

                                            {{ $item->variant_label }}

                                        </span>

                                    @endif

                                    <strong class="text-gray-900 ml-1">

                                        x{{ $item->quantity }}

                                    </strong>

                                </span>

                                <span class="font-semibold text-gray-900 whitespace-nowrap">

                                    Rp {{ number_format(
                                        $item->subtotal,
                                        0,
                                        ',',
                                        '.'
                                    ) }}

                                </span>

                            </div>

                        @endforeach

                    </div>

                    {{-- INPUT NOMOR RESI --}}

                    @if ($shopOrder->status === 'processing')

                        <form
                            action="{{ route('vendor.orders.ship', $shopOrder) }}"
                            method="POST"
                            class="pt-4 border-t flex flex-col sm:flex-row gap-3">

                            @csrf

                            @method('PATCH')

                            <input
                                type="text"
                                name="tracking_number"
                                placeholder="Masukkan No. Resi atau Info Kurir (Contoh: Kurir Toko - Budi / JP123456)"
                                value="{{ old('tracking_number') }}"
                                maxlength="100"
                                required
                                class="flex-1 rounded-xl border-gray-300 focus:border-emerald-500 focus:ring-emerald-500 text-sm">

                            <button
                                type="submit"
                                class="px-5 py-2.5 bg-[#0B1930] hover:bg-[#162848] text-white text-xs font-bold rounded-xl transition">

                                🚚 Antar Barang & Input Resi

                            </button>

                        </form>

                    @elseif (in_array($shopOrder->status, ['shipped', 'completed']))

                        <div class="pt-3 border-t text-xs font-semibold text-emerald-700">

                            🚚 Info Pengiriman
                            ({{ $shopOrder->courier ?? 'Kurir Toko' }}):

                            <span class="font-extrabold">

                                {{ $shopOrder->tracking_number ?? '-' }}

                            </span>

                        </div>

                    @endif

                </div>

            @empty

                {{-- BELUM ADA PESANAN --}}

                <div class="bg-white rounded-2xl border border-gray-200 p-12 text-center space-y-2">

                    <div class="text-4xl">
                        📭
                    </div>

                    <h3 class="text-base font-bold text-gray-900">
                        Belum ada pesanan masuk
                    </h3>

                    <p class="text-xs text-gray-500">
                        Pesanan dari pembeli akan otomatis muncul di halaman ini.
                    </p>

                </div>

            @endforelse

            {{-- PAGINATION --}}

            {{ $shopOrders->links() }}

        </div>

    </div>

</x-app-layout>
