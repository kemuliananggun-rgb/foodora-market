<x-app-layout title="Pengiriman — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Pengiriman & Kurir</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Pantau nomor resi per pesanan dan kelola daftar kurir aktif.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Tabel Resi per Pesanan --}}
            <x-admin.card :padded="false" class="lg:col-span-8 overflow-hidden">
                <form method="GET" action="{{ route('admin.shipments.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari resi, invoice, atau toko..."
                           class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">

                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                        <option value="">Semua Status</option>
                        <option value="processing" @selected(request('status') === 'processing')>Dikemas</option>
                        <option value="shipped" @selected(request('status') === 'shipped')>Dikirim</option>
                        <option value="completed" @selected(in_array(request('status'), ['completed', 'delivered'], true))>Selesai</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                    </select>

                    <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    <x-admin.button :href="route('admin.shipments.index')" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-xs sm:text-sm">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Invoice</th>
                                <th class="px-4 py-3">Toko</th>
                                <th class="px-4 py-3">Kurir</th>
                                <th class="px-4 py-3">Nomor Resi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($rows as $row)
                                <tr class="hover:bg-[#F5F7FA]">
                                    <td class="px-4 py-3 font-bold text-[#0B1930]">{{ $row->order?->invoice_number ?? '-' }}</td>
                                    <td class="px-4 py-3 text-[#1F2937]">{{ $row->shop?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-[#57534E]">{{ $row->courier ?? '-' }}</td>
                                    <td class="px-4 py-3 font-mono text-xs">{{ $row->tracking_number ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag :tone="in_array($row->status, ['delivered', 'completed'], true) ? 'success' : ($row->status === 'cancelled' ? 'danger' : 'neutral')">
                                            {{ match ($row->status) {
                                                'processing' => 'Dikemas',
                                                'shipped' => 'Dikirim',
                                                'delivered', 'completed' => 'Selesai',
                                                'cancelled' => 'Dibatalkan',
                                                default => ucfirst($row->status),
                                            } }}
                                        </x-ui.status-tag>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        @if ($row->order)
                                            <x-admin.button :href="route('admin.orders.show', $row->order)" variant="secondary" size="sm">Detail</x-admin.button>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-xs text-[#57534E]">Belum ada data pengiriman.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($rows->hasPages())
                    <div class="p-4 border-t border-[#E7E5E4]">
                        {{ $rows->links() }}
                    </div>
                @endif
            </x-admin.card>

            {{-- Daftar Kurir Aktif --}}
            <x-admin.card class="lg:col-span-4 space-y-3">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Daftar Kurir Aktif</h2>
                <div class="divide-y divide-[#E7E5E4]">
                    @forelse ($couriers as $courier)
                        <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <p class="font-bold text-[#1F2937]">{{ $courier->name }}</p>
                                <p class="text-[11px] text-[#57534E]">{{ $courier->service_type ?? $courier->code }}</p>
                            </div>
                            <form method="POST" action="{{ route('admin.couriers.toggle', $courier) }}">
                                @csrf
                                @method('PATCH')
                                <x-admin.button type="submit" :variant="$courier->is_active ? 'success' : 'outline'" size="sm">
                                    {{ $courier->is_active ? 'Aktif' : 'Nonaktif' }}
                                </x-admin.button>
                            </form>
                        </div>
                    @empty
                        <p class="text-xs text-[#57534E]">Belum ada data kurir.</p>
                    @endforelse
                </div>
            </x-admin.card>
        </div>
    </div>
</x-app-layout>
