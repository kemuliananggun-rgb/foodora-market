<x-app-layout title="Komplain & Retur — Foodora Market">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6">

        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Komplain & Retur Pesanan</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Ajukan kendala pesanan atau pengembalian barang disertai bukti foto.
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

        <div class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">
            {{-- Form Pengajuan Baru --}}
            <x-ui.card class="min-[800px]:col-span-5 space-y-4">
                <h2 class="text-base font-extrabold text-[#0B1930] pb-3 border-b border-[#E7E5E4]">
                    Buat Pengajuan Baru
                </h2>

                @if ($eligibleShopOrders->isEmpty())
                    <p class="text-sm text-[#57534E]">
                        Belum ada pesanan yang dapat diajukan komplain atau retur.
                    </p>
                @else
                    <form action="{{ route('complaints.store-form') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf

                        <x-ui.field label="Pilih Pesanan Toko" name="shop_order_id">
                            <select name="shop_order_id" required class="foodora-input text-sm">
                                <option value="">-- Pilih Pesanan --</option>
                                @foreach ($eligibleShopOrders as $so)
                                    <option value="{{ $so->id }}" @selected(old('shop_order_id') == $so->id)>
                                        {{ $so->order->invoice_number }} — {{ $so->shop?->name }}
                                    </option>
                                @endforeach
                            </select>
                        </x-ui.field>

                        <x-ui.field label="Jenis Pengajuan" name="type">
                            <select name="type" required class="foodora-input text-sm">
                                <option value="complaint" @selected(old('type') === 'complaint')>Komplain Pesanan</option>
                                <option value="return" @selected(old('type') === 'return')>Pengajuan Retur</option>
                            </select>
                        </x-ui.field>

                        <x-ui.field label="Alasan Kendala" name="reason">
                            <input type="text" name="reason" value="{{ old('reason') }}" required placeholder="Contoh: Item tidak lengkap / kemasan bocor" class="foodora-input">
                        </x-ui.field>

                        <x-ui.field label="Deskripsi Lengkap" name="description">
                            <textarea name="description" rows="4" required placeholder="Jelaskan kendala yang dialami secara rinci..." class="foodora-input">{{ old('description') }}</textarea>
                        </x-ui.field>

                        <x-ui.field label="Foto Bukti (Opsional, maks 2MB)" name="photo">
                            <input type="file" name="photo" accept="image/*" class="text-xs text-[#57534E] file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:bg-[#E3EAF3] file:text-[#0B1930] file:font-semibold">
                        </x-ui.field>

                        <x-ui.button type="submit" variant="primary" size="md" class="w-full">
                            Kirim Pengajuan
                        </x-ui.button>
                    </form>
                @endif
            </x-ui.card>

            {{-- Riwayat Pengajuan --}}
            <div class="min-[800px]:col-span-7 space-y-4">
                <h2 class="text-base font-extrabold text-[#0B1930]">Riwayat Pengajuan Anda</h2>

                @forelse ($complaints as $complaint)
                    <x-ui.card class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-[#E7E5E4]">
                            <div class="flex flex-wrap items-center gap-2">
                                <x-ui.status-tag tone="neutral">{{ $complaint->type_label }}</x-ui.status-tag>
                                <span class="text-xs font-bold text-[#0B1930]">
                                    {{ $complaint->order?->invoice_number }} • {{ $complaint->shopOrder?->shop?->name }}
                                </span>
                            </div>
                            <x-ui.status-tag :tone="$complaint->status === 'resolved' ? 'success' : ($complaint->status === 'rejected' ? 'danger' : 'neutral')">
                                {{ $complaint->status_label }}
                            </x-ui.status-tag>
                        </div>

                        <div>
                            <h3 class="text-sm font-bold text-[#1F2937]">{{ $complaint->reason }}</h3>
                            <p class="text-sm text-[#57534E] mt-1">{{ $complaint->description }}</p>
                        </div>

                        @if ($complaint->photo_path)
                            <div>
                                <img src="{{ asset('storage/' . $complaint->photo_path) }}"
                                     alt="Bukti komplain"
                                     class="w-28 h-24 object-cover rounded-[10px] border border-[#E7E5E4]">
                            </div>
                        @endif

                        @if ($complaint->resolution_note)
                            <x-ui.alert type="info" :message="'Catatan penyelesaian: ' . $complaint->resolution_note" />
                        @endif

                        <div class="flex items-center justify-between text-xs text-[#57534E] pt-2 border-t border-[#E7E5E4]">
                            <span>Diajukan {{ $complaint->created_at->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB</span>
                            @if ($complaint->order)
                                <a href="{{ route('orders.show', $complaint->order) }}" class="font-bold text-[#34547C] hover:underline">
                                    Lihat Pesanan
                                </a>
                            @endif
                        </div>
                    </x-ui.card>
                @empty
                    <x-ui.card class="text-center py-12">
                        <p class="text-sm font-bold text-[#1F2937]">Belum ada pengajuan komplain atau retur</p>
                        <p class="text-xs text-[#57534E] mt-1">Riwayat pengajuan Anda akan muncul di sini.</p>
                    </x-ui.card>
                @endforelse

                @if ($complaints->hasPages())
                    <div>{{ $complaints->links() }}</div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
