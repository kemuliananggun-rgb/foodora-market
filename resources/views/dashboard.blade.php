@php
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
@endphp

<x-app-layout :title="$isAdmin ? 'Dashboard Admin — Foodora Market' : 'Dashboard — Foodora Market'">
    @if ($isAdmin)
        <div class="space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h1 class="text-xl font-extrabold text-[#0B1930]">Dashboard Administrator</h1>
                    <p class="text-xs text-[#57534E] mt-0.5">Ringkasan operasional marketplace Foodora Market.</p>
                </div>
                <span class="text-xs font-semibold text-[#57534E]">
                    {{ now()->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </span>
            </div>

            @if (session('success'))
                <x-ui.alert type="success" :message="session('success')" />
            @endif

            {{-- 4 Kartu Statistik Utama --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Total pengguna</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ number_format($totalUsers, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#57534E] mt-1">Pelanggan, seller, dan admin</p>
                </x-admin.card>

                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Total toko</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ number_format($totalShops, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#57534E] mt-1">Terdaftar di platform</p>
                </x-admin.card>

                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Total produk</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ number_format($totalProducts, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#57534E] mt-1">Produk seluruh toko</p>
                </x-admin.card>

                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Transaksi hari ini</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ number_format($todayTransactions, 0, ',', '.') }}</p>
                    <p class="text-[11px] text-[#166534] font-semibold mt-1">
                        Rp{{ number_format($todayRevenue, 0, ',', '.') }}
                    </p>
                </x-admin.card>
            </div>

            {{-- Grafik Batang Tren Penjualan 7 Hari + Panel Perlu Tindakan --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
                <x-admin.card class="lg:col-span-8 flex flex-col justify-between space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#0B1930]">Tren Penjualan 7 Hari Terakhir</h2>
                            <p class="text-xs text-[#57534E]">Nilai transaksi lunas dan COD harian</p>
                        </div>
                        <x-ui.status-tag tone="neutral">7 Hari</x-ui.status-tag>
                    </div>

                    <div class="grid grid-cols-7 gap-2.5 items-end h-44 pt-4 border-t border-[#E7E5E4]">
                        @foreach ($salesChart as $bar)
                            @php
                                $pct = $bar['total'] > 0 ? max(8, (int) round(($bar['total'] / $maxChartTotal) * 100)) : 4;
                            @endphp
                            <div class="flex flex-col items-center justify-end h-full gap-1.5" title="Rp{{ number_format($bar['total'], 0, ',', '.') }}">
                                <span class="text-[10px] font-bold text-[#57534E] truncate max-w-full">
                                    {{ $bar['total'] > 0 ? 'Rp' . number_format($bar['total'] / 1000, 0) . 'rb' : '0' }}
                                </span>
                                <div class="w-full max-w-[38px] bg-[#E3EAF3] rounded-t-[4px] flex items-end overflow-hidden h-28">
                                    <div class="w-full rounded-t-[4px] {{ $bar['total'] > 0 ? 'bg-[#34547C]' : 'bg-[#CBD5E1]' }}"
                                         style="height: {{ $pct }}%"></div>
                                </div>
                                <span class="text-[11px] font-semibold text-[#1F2937]">{{ $bar['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </x-admin.card>

                <x-admin.card class="lg:col-span-4 space-y-3">
                    <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Perlu Tindakan</h2>

                    <a href="{{ route('admin.shops.index', ['status' => 'pending']) }}"
                       class="flex items-center justify-between p-3 rounded-[6px] border border-[#E7E5E4] hover:bg-[#EAF0F8] transition">
                        <div>
                            <p class="text-xs font-bold text-[#0B1930]">Seller menunggu verifikasi</p>
                            <p class="text-[11px] text-[#57534E]">Periksa KTP dan dokumen usaha</p>
                        </div>
                        <x-ui.status-tag :tone="$pendingVerifications > 0 ? 'danger' : 'neutral'">
                            {{ $pendingVerifications }}
                        </x-ui.status-tag>
                    </a>

                    <a href="{{ route('admin.payouts.index', ['status' => 'pending']) }}"
                       class="flex items-center justify-between p-3 rounded-[6px] border border-[#E7E5E4] hover:bg-[#EAF0F8] transition">
                        <div>
                            <p class="text-xs font-bold text-[#0B1930]">Pencairan diajukan</p>
                            <p class="text-[11px] text-[#57534E]">Menunggu persetujuan transfer</p>
                        </div>
                        <x-ui.status-tag :tone="$pendingPayouts > 0 ? 'danger' : 'neutral'">
                            {{ $pendingPayouts }}
                        </x-ui.status-tag>
                    </a>

                    <a href="{{ route('admin.complaints.index', ['status' => 'open']) }}"
                       class="flex items-center justify-between p-3 rounded-[6px] border border-[#E7E5E4] hover:bg-[#EAF0F8] transition">
                        <div>
                            <p class="text-xs font-bold text-[#0B1930]">Pengaduan baru</p>
                            <p class="text-[11px] text-[#57534E]">Kasus retur & komplain pembeli</p>
                        </div>
                        <x-ui.status-tag :tone="$openComplaints > 0 ? 'danger' : 'neutral'">
                            {{ $openComplaints }}
                        </x-ui.status-tag>
                    </a>
                </x-admin.card>
            </div>

            {{-- Tabel Produk dari Semua Toko --}}
            <x-admin.card :padded="false" class="overflow-hidden">
                <div class="p-4 border-b border-[#E7E5E4] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Produk dari Semua Toko</h2>
                        <p class="text-xs text-[#57534E]">Pantau katalog aktif seluruh seller</p>
                    </div>

                    <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-center gap-2">
                        <input type="search"
                               name="search"
                               value="{{ request('search') }}"
                               placeholder="Cari produk atau toko..."
                               class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-52 text-xs">
                        <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-36 text-xs">
                            <option value="">Semua Status</option>
                            <option value="active" @selected(request('status') === 'active')>Aktif</option>
                            <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                        </select>
                        <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    </form>
                </div>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-xs sm:text-sm">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3">Toko</th>
                                <th class="px-4 py-3">Kategori</th>
                                <th class="px-4 py-3">Harga</th>
                                <th class="px-4 py-3">Stok</th>
                                <th class="px-4 py-3">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($allProducts as $prod)
                                <tr class="hover:bg-[#F5F7FA]">
                                    <td class="px-4 py-3 font-semibold text-[#1F2937]">{{ $prod->name }}</td>
                                    <td class="px-4 py-3 text-[#57534E]">{{ $prod->shop?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-[#57534E]">{{ $prod->category?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 font-bold text-[#0B1930]">Rp{{ number_format($prod->price, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $prod->stock }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag :tone="$prod->is_active ? 'success' : 'danger'">
                                            {{ $prod->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </x-ui.status-tag>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-8 text-center text-xs text-[#57534E]">Belum ada data produk.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($allProducts->hasPages())
                    <div class="p-4 border-t border-[#E7E5E4]">
                        {{ $allProducts->links() }}
                    </div>
                @endif
            </x-admin.card>
        </div>
    @else
        {{-- Dashboard Pelanggan (Selaras Design System 1200px) --}}
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">
            <div class="bg-[#0B1930] text-white rounded-[12px] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-semibold text-[#E3EAF3]">Halo, {{ $user->name }}</p>
                    <h1 class="text-2xl font-extrabold mt-1">Dashboard Pelanggan</h1>
                    <p class="text-sm text-white/80 mt-1">Pantau pesanan aktif, alamat pengiriman, dan menu rekomendasi.</p>
                </div>
                <div class="flex flex-wrap gap-2.5">
                    <x-ui.button :href="route('home')" variant="secondary" size="sm" class="!bg-white !text-[#0B1930] !border-white">
                        Jelajahi Menu
                    </x-ui.button>
                    <x-ui.button :href="route('orders.index')" variant="primary" size="sm" class="!bg-[#34547C]">
                        Pesanan Saya
                    </x-ui.button>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-ui.card>
                    <p class="text-xs font-semibold text-[#57534E]">Total Pesanan</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ $myOrdersCount ?? 0 }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-xs font-semibold text-[#57534E]">Sedang Dikirim / Diproses</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ $activeDeliveries ?? 0 }}</p>
                </x-ui.card>
                <x-ui.card>
                    <p class="text-xs font-semibold text-[#57534E]">Alamat Tersimpan</p>
                    <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ $myAddressesCount ?? 0 }}</p>
                </x-ui.card>
            </div>

            @if (isset($recentOrders) && $recentOrders->isNotEmpty())
                <x-ui.card class="space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-base font-extrabold text-[#0B1930]">Pesanan Terbaru</h2>
                        <a href="{{ route('orders.index') }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                    </div>
                    <div class="divide-y divide-[#E7E5E4]">
                        @foreach ($recentOrders as $order)
                            <div class="py-3 flex items-center justify-between gap-4 text-sm">
                                <div>
                                    <p class="font-bold text-[#0B1930]">{{ $order->invoice_number }}</p>
                                    <p class="text-xs text-[#57534E]">{{ $order->created_at->format('d M Y, H:i') }}</p>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-extrabold text-[#0B1930]">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</span>
                                    <x-ui.button :href="route('orders.show', $order)" variant="secondary" size="sm">Detail</x-ui.button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            @if (isset($products) && $products->isNotEmpty())
                <section class="space-y-4">
                    <h2 class="text-lg font-extrabold text-[#0B1930]">Rekomendasi Menu</h2>
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-[repeat(auto-fill,minmax(200px,1fr))] gap-4">
                        @foreach ($products as $product)
                            <x-ui.product-card :product="$product" />
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    @endif
</x-app-layout>
