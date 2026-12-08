<x-app-layout title="Detail Transaksi — Admin Foodora Market">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Detail Transaksi #{{ $order->invoice_number }}</h1>
                <p class="text-xs text-[#57534E] mt-0.5">{{ $order->created_at?->format('d M Y, H:i') }} WIB</p>
            </div>
            <x-admin.button :href="route('admin.orders.index')" variant="secondary" size="sm">
                Kembali ke Pesanan
            </x-admin.button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <x-admin.card class="space-y-3 text-xs">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Informasi Pelanggan</h2>
                <div class="flex justify-between"><span class="text-[#57534E]">Akun</span><strong>{{ $order->user?->name ?? '-' }}</strong></div>
                <div class="flex justify-between"><span class="text-[#57534E]">Penerima</span><strong>{{ $order->recipient_name }}</strong></div>
                <div class="flex justify-between"><span class="text-[#57534E]">Telepon</span><strong>{{ $order->recipient_phone }}</strong></div>
                <div class="pt-2 border-t border-[#E7E5E4]">
                    <span class="text-[#57534E] block mb-1">Alamat Pengiriman</span>
                    <p class="text-[#1F2937] leading-relaxed">
                        {{ $order->shipping_address }}, {{ $order->shipping_village }}, {{ $order->shipping_district }}, {{ $order->shipping_city }}, {{ $order->shipping_province }} {{ $order->shipping_postal_code }}
                    </p>
                </div>
            </x-admin.card>

            <x-admin.card class="space-y-3 text-xs">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Informasi Pembayaran</h2>
                <div class="flex justify-between"><span class="text-[#57534E]">Subtotal</span><strong>Rp{{ number_format($order->total_price, 0, ',', '.') }}</strong></div>
                <div class="flex justify-between"><span class="text-[#57534E]">Ongkos Kirim</span><strong>Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</strong></div>
                @if (($order->service_fee ?? 0) > 0)
                    <div class="flex justify-between"><span class="text-[#57534E]">Biaya Layanan</span><strong>Rp{{ number_format($order->service_fee, 0, ',', '.') }}</strong></div>
                @endif
                @if (($order->discount_amount ?? 0) > 0)
                    <div class="flex justify-between text-[#166534]"><span>Diskon Voucher</span><strong>-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</strong></div>
                @endif
                <div class="flex justify-between"><span class="text-[#57534E]">Metode</span><strong class="uppercase">{{ $order->payment_channel ?? $order->payment_method }}</strong></div>
                <div class="flex justify-between items-center pt-2 border-t border-[#E7E5E4]">
                    <span class="font-bold text-[#1F2937]">Total</span>
                    <span class="text-base font-extrabold text-[#0B1930]">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</span>
                </div>
            </x-admin.card>
        </div>

        <x-admin.card :padded="false" class="overflow-hidden">
            <div class="p-4 border-b border-[#E7E5E4]">
                <h2 class="text-sm font-extrabold text-[#0B1930]">Rincian Paket per Toko</h2>
            </div>
            <div class="divide-y divide-[#E7E5E4]">
                @foreach ($order->shopOrders as $shopOrder)
                    <div class="p-4 space-y-2.5 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="font-bold text-sm text-[#0B1930]">{{ $shopOrder->shop?->name ?? 'Toko' }} ({{ $shopOrder->sub_invoice }})</span>
                            <x-ui.status-tag tone="neutral">{{ $shopOrder->status }}</x-ui.status-tag>
                        </div>
                        @foreach ($shopOrder->items as $item)
                            <div class="flex justify-between">
                                <span>{{ $item->product_name }} x{{ $item->quantity }}</span>
                                <span class="font-bold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                            </div>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </x-admin.card>
    </div>
</x-app-layout>
