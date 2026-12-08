<x-app-layout title="Pesanan Saya — Foodora Market">
    @php
        $tabs = [
            '' => 'Semua',
            'unpaid' => 'Belum bayar',
            'processing' => 'Diproses',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
        ];
        $activeTab = request('status', '');
        if ($activeTab === 'pending_payment') $activeTab = 'unpaid';
        if ($activeTab === 'delivered') $activeTab = 'completed';
    @endphp

    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Pesanan Saya</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Pantau status pembayaran, pengiriman, ulasan, dan pengajuan komplain Anda.
                </p>
            </div>
            <x-ui.button :href="route('complaints.index')" variant="secondary" size="sm">
                Komplain & Retur
            </x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" :message="session('status')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        {{-- Tab Status --}}
        <div class="flex gap-2 overflow-x-auto pb-1 border-b border-[#E7E5E4]">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('orders.index', $key !== '' ? ['status' => $key] : []) }}"
                   class="shrink-0 px-4 py-2.5 rounded-t-[10px] text-sm font-bold transition
                   {{ $activeTab === $key
                       ? 'bg-[#EAF0F8] border-b-2 border-[#0B1930] text-[#0B1930]'
                       : 'text-[#57534E] hover:text-[#0B1930] hover:bg-white' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>

        {{-- Daftar Kartu Pesanan --}}
        <div class="space-y-4">
            @forelse ($orders as $order)
                @php
                    $isUnpaidOnline = !$order->isCod() && in_array($order->payment_status, ['unpaid', 'pending', 'failed'], true);
                    $isExpiredOrCancelled = !$order->isCod() && in_array($order->payment_status, ['expired', 'expire', 'cancelled', 'cancel', 'deny'], true);
                @endphp

                <x-ui.card :padded="false" class="overflow-hidden">
                    {{-- Header Invoice --}}
                    <div class="px-5 py-4 bg-[#F5F7FA] border-b border-[#E7E5E4] flex flex-wrap items-center justify-between gap-3">
                        <div class="flex flex-wrap items-center gap-3 text-xs">
                            <span class="font-extrabold text-sm text-[#0B1930]">{{ $order->invoice_number }}</span>
                            <span class="text-[#57534E]">{{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                        </div>

                        <div class="flex items-center gap-2">
                            @if ($order->payment_status === 'paid')
                                <x-ui.status-tag tone="success">Lunas</x-ui.status-tag>
                            @elseif ($order->isCod())
                                <x-ui.status-tag tone="neutral">COD</x-ui.status-tag>
                            @elseif ($isExpiredOrCancelled)
                                <x-ui.status-tag tone="danger">{{ $order->payment_status_label }}</x-ui.status-tag>
                            @else
                                <x-ui.status-tag tone="neutral">Belum bayar</x-ui.status-tag>
                            @endif
                        </div>
                    </div>

                    {{-- Daftar Toko & Produk --}}
                    <div class="divide-y divide-[#E7E5E4]">
                        @foreach ($order->shopOrders as $shopOrder)
                            @php
                                $statusMap = [
                                    'pending_payment' => ['label' => 'Belum bayar', 'tone' => 'neutral'],
                                    'processing' => ['label' => 'Diproses', 'tone' => 'neutral'],
                                    'shipped' => ['label' => 'Dikirim', 'tone' => 'blue'],
                                    'delivered' => ['label' => 'Selesai', 'tone' => 'success'],
                                    'completed' => ['label' => 'Selesai', 'tone' => 'success'],
                                    'cancelled' => ['label' => 'Dibatalkan', 'tone' => 'danger'],
                                ];
                                $badge = $statusMap[$shopOrder->status] ?? ['label' => ucfirst($shopOrder->status), 'tone' => 'neutral'];
                            @endphp

                            <div class="p-5 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                                        </svg>
                                        <span class="text-sm font-extrabold text-[#0B1930]">
                                            {{ $shopOrder->shop?->name ?? 'Toko' }}
                                        </span>
                                        @if ($shopOrder->shop?->city)
                                            <span class="text-xs text-[#57534E]">• {{ $shopOrder->shop->city }}</span>
                                        @endif
                                    </div>

                                    <x-ui.status-tag :tone="$badge['tone']">{{ $badge['label'] }}</x-ui.status-tag>
                                </div>

                                <div class="space-y-3">
                                    @foreach ($shopOrder->items as $item)
                                        <div class="flex items-center justify-between gap-4">
                                            <div class="flex items-center gap-3 min-w-0">
                                                <div class="w-16 h-14 rounded-[10px] bg-[#E3EAF3] overflow-hidden shrink-0 border border-[#E7E5E4]">
                                                    @if ($item->product?->image)
                                                        <img src="{{ asset('storage/' . $item->product->image) }}"
                                                             alt="{{ $item->product_name }}"
                                                             class="w-full h-full object-cover">
                                                    @else
                                                        <div class="w-full h-full flex items-center justify-center text-[#34547C]">
                                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                                                            </svg>
                                                        </div>
                                                    @endif
                                                </div>

                                                <div class="min-w-0">
                                                    <p class="text-sm font-bold text-[#1F2937] truncate">{{ $item->product_name }}</p>
                                                    <div class="flex flex-wrap items-center gap-2 text-xs text-[#57534E] mt-0.5">
                                                        @if ($item->variant_label)
                                                            <span>{{ $item->variant_label }}</span>
                                                            <span>•</span>
                                                        @endif
                                                        <span>{{ $item->quantity }} x Rp{{ number_format($item->price, 0, ',', '.') }}</span>
                                                    </div>
                                                </div>
                                            </div>

                                            <span class="text-sm font-bold text-[#0B1930] shrink-0">
                                                Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>

                    {{-- Footer Total & Tombol Lihat Detail --}}
                    <div class="px-5 py-4 bg-[#F5F7FA]/70 border-t border-[#E7E5E4] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <span class="text-xs text-[#57534E]">Total Pesanan</span>
                            <p class="text-lg font-extrabold text-[#0B1930]">
                                Rp{{ number_format($order->grand_total, 0, ',', '.') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            @if ($isUnpaidOnline)
                                <x-ui.button :href="route('orders.pay', $order)" variant="primary" size="sm">
                                    Bayar Sekarang
                                </x-ui.button>
                            @else
                                <x-ui.button :href="route('orders.show', $order)" variant="primary" size="sm">
                                    Lihat detail
                                </x-ui.button>
                            @endif
                        </div>
                    </div>
                </x-ui.card>
            @empty
                <x-ui.card class="text-center py-14">
                    <div class="w-16 h-16 mx-auto rounded-[12px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center">
                        <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 3h12v18l-3-2-3 2-3-2-3 2V3zM9 8h6M9 12h6"/>
                        </svg>
                    </div>
                    <h2 class="mt-4 text-lg font-extrabold text-[#0B1930]">Belum ada pesanan</h2>
                    <p class="mt-1 text-sm text-[#57534E] max-w-sm mx-auto">
                        {{ $activeTab !== '' ? 'Tidak ada pesanan pada tab status ini.' : 'Mulai belanja produk kuliner favorit Anda di Foodora Market.' }}
                    </p>
                    <div class="mt-6">
                        <x-ui.button :href="$activeTab !== '' ? route('orders.index') : route('home')" variant="primary" size="sm">
                            {{ $activeTab !== '' ? 'Lihat Semua Pesanan' : 'Jelajahi Produk' }}
                        </x-ui.button>
                    </div>
                </x-ui.card>
            @endforelse
        </div>

        @if ($orders->hasPages())
            <div>
                {{ $orders->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
