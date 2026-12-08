<x-app-layout title="Toko & Verifikasi — Admin Foodora Market">
    <div class="space-y-5">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Toko & Verifikasi Seller</h1>
                <p class="text-xs text-[#57534E] mt-0.5">Tinjau pengajuan pendaftaran toko dan kategori usaha, lalu setujui atau tolak.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-xs">
                <x-ui.status-tag tone="neutral">Total: {{ $totalShops }}</x-ui.status-tag>
                <x-ui.status-tag tone="success">Aktif: {{ $activeShops }}</x-ui.status-tag>
                <x-ui.status-tag tone="danger">Menunggu/Nonaktif: {{ $pendingShops + $suspendedShops }}</x-ui.status-tag>
            </div>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        {{-- Split Layout: Daftar Pengajuan di Kiri, Panel Detail di Kanan --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

            {{-- Kiri: Daftar Toko --}}
            <x-admin.card :padded="false" class="lg:col-span-7 overflow-hidden">
                <form method="GET" action="{{ route('admin.shops.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari toko, kota, atau seller..."
                           class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">

                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                        <option value="">Semua Status</option>
                        <option value="pending" @selected(request('status') === 'pending')>Menunggu</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="suspended" @selected(request('status') === 'suspended')>Ditolak/Nonaktif</option>
                    </select>

                    <x-admin.button type="submit" variant="primary" size="sm">Filter</x-admin.button>
                    <x-admin.button :href="route('admin.shops.index')" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[580px] text-left text-xs">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Toko</th>
                                <th class="px-4 py-3">Pemilik</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($shops as $shop)
                                @php
                                    $isSelected = $selectedShop && $selectedShop->id === $shop->id;
                                @endphp
                                <tr class="{{ $isSelected ? 'bg-[#EAF0F8]' : 'hover:bg-[#F5F7FA]' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#0B1930]">{{ $shop->name }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $shop->city ?? '-' }} • {{ $shop->products_count }} produk</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-[#1F2937]">{{ $shop->user?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $shop->user?->email ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        @if ($shop->is_suspended)
                                            <x-ui.status-tag tone="danger">Ditolak / Nonaktif</x-ui.status-tag>
                                        @elseif ($shop->is_active)
                                            <x-ui.status-tag tone="success">Aktif</x-ui.status-tag>
                                        @else
                                            <x-ui.status-tag tone="neutral">Menunggu</x-ui.status-tag>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <x-admin.button :href="route('admin.shops.index', array_merge(request()->query(), ['shop_id' => $shop->id]))"
                                                        :variant="$isSelected ? 'primary' : 'secondary'"
                                                        size="sm">
                                            Detail
                                        </x-admin.button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-[#57534E]">Belum ada data toko.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($shops->hasPages())
                    <div class="p-4 border-t border-[#E7E5E4]">
                        {{ $shops->links() }}
                    </div>
                @endif
            </x-admin.card>

            {{-- Kanan: Panel Detail Verifikasi --}}
            <x-admin.card class="lg:col-span-5 space-y-4">
                @if ($selectedShop)
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E7E5E4]">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#34547C]">Detail Pengajuan Toko</p>
                            <h2 class="text-base font-extrabold text-[#0B1930] mt-0.5">{{ $selectedShop->name }}</h2>
                        </div>
                        @if ($selectedShop->is_suspended)
                            <x-ui.status-tag tone="danger">Nonaktif</x-ui.status-tag>
                        @elseif ($selectedShop->is_active)
                            <x-ui.status-tag tone="success">Aktif</x-ui.status-tag>
                        @else
                            <x-ui.status-tag tone="neutral">Menunggu</x-ui.status-tag>
                        @endif
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <span class="text-[#57534E]">Pemilik</span>
                            <strong class="text-[#1F2937]">{{ $selectedShop->user?->name ?? '-' }}</strong>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#57534E]">Email Verifikasi</span>
                            <x-ui.status-tag :tone="$selectedShop->user?->hasVerifiedEmail() ? 'success' : 'danger'">
                                {{ $selectedShop->user?->hasVerifiedEmail() ? 'Terverifikasi' : 'Belum Verifikasi' }}
                            </x-ui.status-tag>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#57534E]">Kategori Utama</span>
                            <strong class="text-[#1F2937]">{{ $selectedShop->primaryCategory?->name ?? 'Makanan & Minuman' }}</strong>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#57534E]">Kota & Telepon</span>
                            <span class="text-[#1F2937]">{{ $selectedShop->city ?? '-' }} • {{ $selectedShop->phone ?? '-' }}</span>
                        </div>
                        <div class="flex justify-between gap-2">
                            <span class="text-[#57534E]">Saldo Seller</span>
                            <strong class="text-[#0B1930]">Rp{{ number_format($selectedShop->balance ?? 0, 0, ',', '.') }}</strong>
                        </div>
                    </div>

                    {{-- Tombol Setujui & Tolak --}}
                    <div class="pt-3 border-t border-[#E7E5E4] space-y-2.5">
                        <div class="grid grid-cols-2 gap-2.5">
                            <form method="POST"
                                  action="{{ route('admin.shops.approve', $selectedShop->id) }}"
                                  onsubmit="return confirm('Setujui dan aktifkan toko {{ $selectedShop->name }}?')">
                                @csrf
                                @method('PATCH')
                                <x-admin.button type="submit" variant="primary" size="md" class="w-full">
                                    Setujui
                                </x-admin.button>
                            </form>

                            <form method="POST"
                                  action="{{ route('admin.shops.deactivate', $selectedShop->id) }}"
                                  onsubmit="return confirm('Tolak atau nonaktifkan toko {{ $selectedShop->name }}?')">
                                @csrf
                                @method('PATCH')
                                <x-admin.button type="submit" variant="danger" size="md" class="w-full">
                                    Tolak
                                </x-admin.button>
                            </form>
                        </div>
                    </div>
                @else
                    <p class="text-xs text-[#57534E] text-center py-8">Pilih salah satu toko di sebelah kiri untuk melihat detail verifikasi.</p>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-app-layout>
