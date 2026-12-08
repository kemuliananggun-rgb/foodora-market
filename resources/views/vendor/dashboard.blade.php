<x-app-layout title="Dashboard — Foodora Seller">
    @php
        $statusLabels = [
            'pending_payment' => 'Menunggu pembayaran',
            'pending' => 'Perlu diproses',
            'processing' => 'Perlu dikirim',
            'shipped' => 'Sedang dikirim',
            'delivered' => 'Terkirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];
    @endphp

    <div class="space-y-6">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#34547C]">Foodora Seller</p>
                <h1 class="mt-1 text-2xl font-extrabold text-[#0B1930]">Dashboard</h1>
                <p class="mt-1 text-sm text-[#57534E]">Ringkasan aktivitas {{ $shop->name }}.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('vendor.orders.index') }}"
                   class="inline-flex min-h-[40px] items-center justify-center rounded-full bg-[#0B1930] px-5 text-sm font-bold text-white transition hover:bg-[#162848]">
                    Lihat Pesanan
                </a>
                <a href="{{ route('vendor.products.index') }}"
                   class="inline-flex min-h-[40px] items-center justify-center rounded-full border border-[#0B1930] px-5 text-sm font-bold text-[#0B1930] transition hover:bg-[#EAF0F8]">
                    Kelola Produk
                </a>
            </div>
        </div>

        <section class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Kunjungan halaman toko</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($totalShopVisits) }}</p>
                <p class="mt-2 text-[11px] text-[#57534E]">Hari ini {{ number_format($todayShopVisits) }} · 7 hari {{ number_format($sevenDaysShopVisits) }}</p>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Kunjungan halaman produk</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($totalProductVisits) }}</p>
                <p class="mt-2 text-[11px] text-[#57534E]">Hari ini {{ number_format($todayProductVisits) }} · 7 hari {{ number_format($sevenDaysProductVisits) }}</p>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Total kunjungan</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($totalVisits) }}</p>
                <p class="mt-2 text-[11px] text-[#57534E]">Hari ini {{ number_format($todayVisits) }} · 7 hari {{ number_format($sevenDaysVisits) }}</p>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Pendapatan bersih pesanan selesai</p>
                <p class="mt-2 text-xl font-extrabold text-[#0B1930]">Rp{{ number_format($netIncome, 0, ',', '.') }}</p>
                <p class="mt-2 text-[11px] text-[#57534E]">Dihitung dari pesanan terkirim atau selesai</p>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Saldo dapat ditarik</p>
                <p class="mt-2 text-xl font-extrabold text-[#0B1930]">Rp{{ number_format($withdrawableBalance, 0, ',', '.') }}</p>
                <a href="{{ route('vendor.finance.index') }}" class="mt-2 inline-flex text-[11px] font-bold text-[#34547C] hover:underline">Buka Saldo & Pencairan</a>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Produk aktif</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($activeProducts) }}</p>
                <a href="{{ route('vendor.products.index') }}" class="mt-2 inline-flex text-[11px] font-bold text-[#34547C] hover:underline">Kelola katalog</a>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Rating toko</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($averageRating, 1) }} <span class="text-base text-amber-500">★</span></p>
                <p class="mt-2 text-[11px] text-[#57534E]">Dari {{ number_format($totalReviews) }} ulasan</p>
            </article>
            <article class="rounded-xl border border-[#E7E5E4] bg-white p-4 shadow-sm">
                <p class="text-xs font-semibold text-[#57534E]">Perlu dibalas</p>
                <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($unrepliedChats + $unansweredComplaints) }}</p>
                <p class="mt-2 text-[11px] text-[#57534E]">{{ $unrepliedChats }} chat · {{ $unansweredComplaints }} komplain</p>
            </article>
        </section>

        <section>
            <div class="mb-3 flex items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-[#0B1930]">Ringkasan pesanan</h2>
                    <p class="mt-0.5 text-xs text-[#57534E]">Status pesanan yang telah terverifikasi dibayar atau menggunakan COD.</p>
                </div>
                <a href="{{ route('vendor.orders.index') }}" class="text-xs font-bold text-[#34547C] hover:underline">Semua pesanan</a>
            </div>
            <div class="grid grid-cols-2 gap-3 xl:grid-cols-4">
                <article class="rounded-xl border border-[#E7E5E4] bg-white p-4">
                    <p class="text-xs font-semibold text-[#57534E]">Total pesanan</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($totalOrders) }}</p>
                </article>
                <article class="rounded-xl border border-[#E7E5E4] bg-white p-4">
                    <p class="text-xs font-semibold text-[#57534E]">Perlu diproses / dikirim</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($ordersToProcess) }}</p>
                </article>
                <article class="rounded-xl border border-[#E7E5E4] bg-white p-4">
                    <p class="text-xs font-semibold text-[#57534E]">Sedang dikirim</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($ordersInTransit) }}</p>
                </article>
                <article class="rounded-xl border border-[#E7E5E4] bg-white p-4">
                    <p class="text-xs font-semibold text-[#57534E]">Selesai</p>
                    <p class="mt-2 text-2xl font-extrabold text-[#0B1930]">{{ number_format($completedOrders) }}</p>
                </article>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-5 xl:grid-cols-2">
            <div class="overflow-hidden rounded-xl border border-[#E7E5E4] bg-white">
                <div class="flex items-center justify-between border-b border-[#E7E5E4] px-4 py-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Pesanan terbaru</h2>
                        <p class="mt-0.5 text-[11px] text-[#57534E]">Lima pesanan terakhir untuk toko ini.</p>
                    </div>
                    <a href="{{ route('vendor.orders.index') }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead class="bg-[#F5F7FA] text-[10px] uppercase tracking-wide text-[#57534E]">
                            <tr>
                                <th class="px-4 py-3">Pesanan</th>
                                <th class="px-4 py-3">Pembeli</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Nilai</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($recentOrders as $shopOrder)
                                <tr>
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#0B1930]">{{ $shopOrder->order?->invoice_number ?? $shopOrder->sub_invoice }}</div>
                                        <div class="mt-1 text-[10px] text-[#78716C]">{{ $shopOrder->created_at?->format('d M Y, H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-[#1F2937]">{{ $shopOrder->order?->recipient_name ?? $shopOrder->order?->user?->name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full bg-[#EAF0F8] px-2 py-1 text-[10px] font-bold text-[#0B1930]">
                                            {{ $statusLabels[$shopOrder->status] ?? ucfirst($shopOrder->status) }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-[#0B1930]">Rp{{ number_format((int) ($shopOrder->seller_earnings ?? $shopOrder->subtotal), 0, ',', '.') }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-8 text-center text-[#78716C]">Belum ada pesanan untuk toko ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-xl border border-[#E7E5E4] bg-white">
                <div class="flex items-center justify-between border-b border-[#E7E5E4] px-4 py-3">
                    <div>
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Produk terpopuler</h2>
                        <p class="mt-0.5 text-[11px] text-[#57534E]">Diurutkan berdasarkan kunjungan detail produk.</p>
                    </div>
                    <a href="{{ route('vendor.products.index') }}" class="text-xs font-bold text-[#34547C] hover:underline">Kelola produk</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[440px] text-left text-xs">
                        <thead class="bg-[#F5F7FA] text-[10px] uppercase tracking-wide text-[#57534E]">
                            <tr>
                                <th class="px-4 py-3">Produk</th>
                                <th class="px-4 py-3 text-right">Dilihat</th>
                                <th class="px-4 py-3 text-right">Terjual</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($popularProducts as $product)
                                <tr>
                                    <td class="px-4 py-3">
                                        <a href="{{ route('vendor.products.edit', $product) }}" class="font-bold text-[#0B1930] hover:underline">{{ $product->name }}</a>
                                        <div class="mt-1 text-[10px] {{ $product->is_active ? 'text-emerald-700' : 'text-[#78716C]' }}">
                                            {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                        </div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-[#1F2937]">{{ number_format((int) $product->views_count) }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-[#1F2937]">{{ number_format($product->sold_total) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-8 text-center text-[#78716C]">Belum ada produk di toko ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>
</x-app-layout>
