<x-app-layout title="Detail & Pelacakan Pesanan — Foodora Market">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Detail & Pelacakan Pesanan</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Invoice <strong class="text-[#0B1930]">#{{ $order->invoice_number }}</strong>
                    • {{ $order->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                </p>
            </div>
            <x-ui.button :href="route('orders.index')" variant="secondary" size="sm">
                Kembali ke Pesanan Saya
            </x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" :message="session('status')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Ringkasan Invoice & Alamat --}}
        <div class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">
            <x-ui.card class="min-[800px]:col-span-8 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E7E5E4]">
                    <div class="flex items-center gap-2">
                        @if ($order->payment_status === 'paid')
                            <x-ui.status-tag tone="success">Pembayaran Lunas</x-ui.status-tag>
                        @elseif ($order->isCod())
                            <x-ui.status-tag tone="neutral">Bayar di Tempat (COD)</x-ui.status-tag>
                        @else
                            <x-ui.status-tag tone="neutral">{{ $order->payment_status_label }}</x-ui.status-tag>
                        @endif
                        <x-ui.status-tag tone="neutral">{{ $order->payment_method_label }}</x-ui.status-tag>
                    </div>
                    <span class="text-xs text-[#57534E]">Total {{ $order->total_items }} item dari {{ $order->total_shops }} toko</span>
                </div>

                <div class="space-y-1.5">
                    <h2 class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Alamat Pengiriman</h2>
                    <p class="text-sm font-bold text-[#1F2937]">
                        {{ $order->recipient_name }} ({{ $order->recipient_phone }})
                    </p>
                    <p class="text-sm text-[#57534E] leading-relaxed">
                        {{ $order->shipping_address }},
                        {{ implode(', ', array_filter([
                            $order->shipping_village,
                            $order->shipping_district,
                            $order->shipping_city,
                            $order->shipping_province,
                            $order->shipping_postal_code,
                        ])) }}
                    </p>
                </div>
            </x-ui.card>

            <x-ui.card class="min-[800px]:col-span-4 space-y-3">
                <h2 class="text-base font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Ringkasan Biaya</h2>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between text-[#57534E]">
                        <span>Subtotal produk</span>
                        <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->total_price, 0, ',', '.') }}</span>
                    </div>
                    <div class="flex justify-between text-[#57534E]">
                        <span>Ongkir</span>
                        <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                    </div>
                    @if (($order->service_fee ?? 0) > 0)
                        <div class="flex justify-between text-[#57534E]">
                            <span>Biaya layanan</span>
                            <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->service_fee, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    @if (($order->discount_amount ?? 0) > 0)
                        <div class="flex justify-between text-[#166534]">
                            <span>Diskon {{ $order->voucher_code ? '(' . $order->voucher_code . ')' : '' }}</span>
                            <span class="font-bold">-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                        </div>
                    @endif
                    <div class="flex justify-between items-center pt-2.5 border-t border-[#E7E5E4]">
                        <span class="font-bold text-[#1F2937]">Total</span>
                        <span class="text-xl font-extrabold text-[#0B1930]">
                            Rp{{ number_format($order->grand_total, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </x-ui.card>
        </div>

        {{-- Pelacakan & Detail per Toko --}}
        @foreach ($order->shopOrders as $shopOrder)
            @php
                $isCompleted = in_array($shopOrder->status, ['delivered', 'completed'], true);
                $isCancelled = $shopOrder->status === 'cancelled';
                $step = match ($shopOrder->status) {
                    'processing' => 2,
                    'shipped' => 3,
                    'delivered', 'completed' => 4,
                    default => 1,
                };
            @endphp

            <x-ui.card class="space-y-5" x-data="{ showComplaintForm: false }">
                {{-- Header Toko --}}
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-[#E7E5E4]">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 class="text-base font-extrabold text-[#0B1930]">{{ $shopOrder->shop->name }}</h2>
                        <span class="text-xs text-[#57534E]">{{ $shopOrder->sub_invoice }}</span>
                        <x-ui.button :href="route('chats.vendor', $shopOrder->shop)" variant="secondary" size="sm">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 11.5a8.5 8.5 0 01-8.5 8.5H4l2-4a8.5 8.5 0 1115-4.5z"/>
                            </svg>
                            Chat Seller
                        </x-ui.button>
                    </div>

                    <div>
                        @if ($isCompleted)
                            <x-ui.status-tag tone="success">Pesanan Selesai</x-ui.status-tag>
                        @elseif ($isCancelled)
                            <x-ui.status-tag tone="danger">Dibatalkan</x-ui.status-tag>
                        @elseif ($shopOrder->status === 'shipped')
                            <x-ui.status-tag tone="blue">Sedang Dikirim</x-ui.status-tag>
                        @elseif ($shopOrder->status === 'processing')
                            <x-ui.status-tag tone="neutral">Sedang Diproses</x-ui.status-tag>
                        @else
                            <x-ui.status-tag tone="neutral">Menunggu Konfirmasi</x-ui.status-tag>
                        @endif
                    </div>
                </div>

                {{-- Pelacakan Status Pengiriman --}}
                @if (!$isCancelled)
                    <div class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-4">
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            @foreach ([
                                1 => ['title' => 'Pesanan Dibuat', 'desc' => 'Diterima sistem'],
                                2 => ['title' => 'Diproses', 'desc' => 'Disiapkan penjual'],
                                3 => ['title' => 'Dikirim', 'desc' => $shopOrder->courier ? $shopOrder->courier : 'Dalam pengantaran'],
                                4 => ['title' => 'Selesai', 'desc' => 'Pesanan diterima'],
                            ] as $idx => $meta)
                                <div class="flex items-start gap-2.5 p-2.5 rounded-[10px] {{ $step >= $idx ? 'bg-[#EAF0F8] border border-[#34547C]' : 'bg-white border border-[#E7E5E4]' }}">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-extrabold shrink-0
                                        {{ $step >= $idx ? 'bg-[#0B1930] text-white' : 'bg-[#E3EAF3] text-[#57534E]' }}">
                                        {{ $idx }}
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-[#0B1930]">{{ $meta['title'] }}</p>
                                        <p class="text-[11px] text-[#57534E] truncate">{{ $meta['desc'] }}</p>
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        @if ($shopOrder->tracking_number)
                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-[#E7E5E4] text-xs">
                                <span class="text-[#57534E]">
                                    Kurir: <strong class="text-[#0B1930]">{{ $shopOrder->courier ?? 'Kurir Toko' }}</strong>
                                </span>
                                <span class="text-[#57534E]">
                                    Nomor Resi: <strong class="text-[#0B1930]">{{ $shopOrder->tracking_number }}</strong>
                                </span>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Banner Konfirmasi Penerimaan --}}
                @if ($shopOrder->status === 'shipped')
                    <div class="p-4 rounded-[12px] bg-[#EAF0F8] border-2 border-[#0B1930] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <h3 class="text-sm font-extrabold text-[#0B1930]">Paket sedang dalam pengiriman</h3>
                            <p class="text-xs text-[#57534E] mt-1">
                                Jika pesanan sudah diterima dengan baik, konfirmasikan penerimaan agar Anda dapat menulis ulasan.
                            </p>
                        </div>
                        <form action="{{ route('orders.receive', $shopOrder) }}" method="POST" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <x-ui.button type="submit" variant="primary" size="md"
                                         onclick="return confirm('Konfirmasi bahwa pesanan dari {{ $shopOrder->shop->name }} sudah diterima dengan baik?')">
                                Pesanan Diterima
                            </x-ui.button>
                        </form>
                    </div>
                @endif

                {{-- Daftar Item + Form Ulasan & Rating --}}
                <div class="divide-y divide-[#E7E5E4]">
                    @foreach ($shopOrder->items as $item)
                        <div class="py-4 first:pt-0 last:pb-0 space-y-3">
                            <div class="flex items-center justify-between gap-4">
                                <div class="flex items-center gap-3.5 min-w-0">
                                    <div class="w-16 h-14 rounded-[10px] bg-[#E3EAF3] overflow-hidden shrink-0 border border-[#E7E5E4]">
                                        @if ($item->product?->image)
                                            <img src="{{ asset('storage/' . $item->product->image) }}" alt="{{ $item->product_name }}" class="w-full h-full object-cover">
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-sm font-bold text-[#1F2937] truncate">{{ $item->product_name }}</p>
                                        @if ($item->variant_label)
                                            <p class="text-xs text-[#57534E]">Varian: {{ $item->variant_label }}</p>
                                        @endif
                                        <p class="text-xs text-[#57534E]">{{ $item->quantity }} x Rp{{ number_format($item->price, 0, ',', '.') }}</p>
                                    </div>
                                </div>
                                <span class="text-sm font-extrabold text-[#0B1930] shrink-0">
                                    Rp{{ number_format($item->subtotal, 0, ',', '.') }}
                                </span>
                            </div>

                            {{-- Form Ulasan & Rating (Muncul setelah selesai/diterima) --}}
                            @if ($isCompleted)
                                @if ($item->review)
                                    <div class="p-3.5 rounded-[12px] bg-[#DCFCE7]/50 border border-[#BBF7D0] space-y-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-xs font-extrabold text-[#166534]">Ulasan Anda</span>
                                            <div class="flex items-center gap-0.5 text-[#0B1930]">
                                                @for ($s = 1; $s <= 5; $s++)
                                                    <svg class="w-3.5 h-3.5 {{ $s <= $item->review->rating ? 'text-[#0B1930]' : 'text-[#E7E5E4]' }}" fill="currentColor" viewBox="0 0 20 20">
                                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                    </svg>
                                                @endfor
                                            </div>
                                        </div>
                                        @if ($item->review->comment)
                                            <p class="text-xs text-[#1F2937]">{{ $item->review->comment }}</p>
                                        @endif
                                        @if ($item->review->image)
                                            <img src="{{ asset('storage/' . $item->review->image) }}" alt="Foto ulasan" class="w-16 h-16 object-cover rounded-lg border border-[#E7E5E4]">
                                        @endif
                                    </div>
                                @else
                                    <form action="{{ route('reviews.store', [$order, $item]) }}"
                                          method="POST"
                                          enctype="multipart/form-data"
                                          x-data="{ stars: 5 }"
                                          class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-3">
                                        @csrf
                                        <input type="hidden" name="rating" :value="stars">

                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-[#0B1930]">Beri Rating & Ulasan</span>
                                            <div class="flex items-center gap-1">
                                                @for ($s = 1; $s <= 5; $s++)
                                                    <button type="button"
                                                            @click="stars = {{ $s }}"
                                                            aria-label="Pilih {{ $s }} bintang"
                                                            class="p-1 rounded hover:bg-[#EAF0F8] transition">
                                                        <svg class="w-5 h-5 transition"
                                                             :class="stars >= {{ $s }} ? 'text-[#0B1930]' : 'text-[#A8A29E]'"
                                                             fill="currentColor" viewBox="0 0 20 20">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                        </svg>
                                                    </button>
                                                @endfor
                                            </div>
                                        </div>

                                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                            <input type="text"
                                                   name="comment"
                                                   placeholder="Ceritakan kualitas rasa, porsi, dan pengemasan..."
                                                   class="sm:col-span-7 foodora-input !min-h-[38px] text-xs">
                                            <input type="file"
                                                   name="image"
                                                   accept="image/*"
                                                   class="sm:col-span-3 text-xs text-[#57534E] file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-[#E3EAF3] file:text-[#0B1930] file:font-semibold">
                                            <x-ui.button type="submit" variant="primary" size="sm" class="sm:col-span-2 w-full">
                                                Kirim Ulasan
                                            </x-ui.button>
                                        </div>
                                    </form>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>

                {{-- Komplain / Retur dengan Foto --}}
                @if (!$isCancelled)
                    <div class="pt-4 border-t border-[#E7E5E4] space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="text-xs text-[#57534E]">
                                Ongkir toko: <strong class="text-[#1F2937]">Rp{{ number_format($shopOrder->shipping_cost, 0, ',', '.') }}</strong>
                            </span>
                            <button type="button"
                                    @click="showComplaintForm = !showComplaintForm"
                                    class="text-xs font-bold text-[#34547C] hover:text-[#0B1930] hover:underline">
                                <span x-text="showComplaintForm ? 'Tutup Form Komplain / Retur' : 'Ajukan Komplain atau Retur'"></span>
                            </button>
                        </div>

                        @if ($shopOrder->relationLoaded('complaints') && $shopOrder->complaints->isNotEmpty())
                            <div class="space-y-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Riwayat Komplain / Retur</p>
                                @foreach ($shopOrder->complaints as $complaint)
                                    <div class="p-3.5 rounded-[10px] bg-[#F5F7FA] border border-[#E7E5E4] flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                                        <div class="space-y-1">
                                            <div class="flex items-center gap-2">
                                                <x-ui.status-tag tone="neutral">{{ $complaint->type_label }}</x-ui.status-tag>
                                                <span class="font-bold text-[#1F2937]">{{ $complaint->reason }}</span>
                                            </div>
                                            <p class="text-[#57534E]">{{ $complaint->description }}</p>
                                        </div>
                                        <div class="flex items-center gap-3 shrink-0">
                                            @if ($complaint->photo_path)
                                                <a href="{{ asset('storage/' . $complaint->photo_path) }}" target="_blank" class="font-bold text-[#34547C] hover:underline">
                                                    Lihat Foto
                                                </a>
                                            @endif
                                            <x-ui.status-tag :tone="$complaint->status === 'resolved' ? 'success' : ($complaint->status === 'rejected' ? 'danger' : 'neutral')">
                                                {{ $complaint->status_label }}
                                            </x-ui.status-tag>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <form x-show="showComplaintForm"
                              x-cloak
                              action="{{ route('orders.complaints.store', [$order, $shopOrder]) }}"
                              method="POST"
                              enctype="multipart/form-data"
                              class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-3">
                            @csrf
                            <h3 class="text-sm font-extrabold text-[#0B1930]">Form Pengajuan Komplain / Retur</h3>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <x-ui.field label="Jenis Pengajuan" name="type">
                                    <select name="type" required class="foodora-input !min-h-[38px] text-xs">
                                        <option value="complaint">Komplain Pesanan</option>
                                        <option value="return">Pengajuan Retur</option>
                                    </select>
                                </x-ui.field>

                                <x-ui.field label="Alasan Kendala" name="reason">
                                    <input type="text" name="reason" required placeholder="Contoh: Pesanan kurang / kemasan rusak" class="foodora-input !min-h-[38px] text-xs">
                                </x-ui.field>
                            </div>

                            <x-ui.field label="Deskripsi Lengkap" name="description">
                                <textarea name="description" rows="3" required placeholder="Jelaskan kronologi kendala yang Anda alami..." class="foodora-input text-xs"></textarea>
                            </x-ui.field>

                            <x-ui.field label="Unggah Foto Bukti (Opsional, maks 2MB)" name="photo">
                                <input type="file" name="photo" accept="image/*" class="text-xs text-[#57534E] file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#E3EAF3] file:text-[#0B1930] file:font-semibold">
                            </x-ui.field>

                            <div class="flex justify-end">
                                <x-ui.button type="submit" variant="primary" size="sm">
                                    Kirim Pengajuan
                                </x-ui.button>
                            </div>
                        </form>
                    </div>
                @endif
            </x-ui.card>
        @endforeach
    </div>
</x-app-layout>
