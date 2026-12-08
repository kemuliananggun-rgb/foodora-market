<x-app-layout title="Komisi — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Komisi Marketplace</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Komisi dihitung otomatis saat pesanan selesai dan saldo seller bertambah sebesar penjualan dikurangi komisi.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Ringkasan Komisi Bulan Ini & Aturan Default --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
            <x-admin.card class="lg:col-span-4">
                <p class="text-xs font-semibold text-[#57534E]">Komisi bulan ini</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-2">Rp{{ number_format($monthCommission, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Total keseluruhan: Rp{{ number_format($totalCommission, 0, ',', '.') }}</p>
            </x-admin.card>

            <x-admin.card class="lg:col-span-3">
                <p class="text-xs font-semibold text-[#57534E]">Pesanan selesai terselesaikan</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-2">{{ number_format($settledOrdersCount, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Saldo seller otomatis tercatat</p>
            </x-admin.card>

            <x-admin.card class="lg:col-span-5 space-y-3">
                <h2 class="text-sm font-extrabold text-[#0B1930]">Aturan Komisi Default</h2>
                <form method="POST"
                      action="{{ route('admin.commissions.default') }}"
                      onsubmit="return confirm('Simpan perubahan tarif komisi default?')"
                      class="flex items-center gap-2.5">
                    @csrf
                    @method('PUT')
                    <input type="number"
                           step="0.1"
                           min="0"
                           max="50"
                           name="default_commission_rate"
                           value="{{ $defaultRate }}"
                           required
                           class="foodora-input !min-h-[38px] !rounded-[6px] w-32 text-xs font-bold">
                    <span class="text-xs font-bold text-[#57534E]">%</span>
                    <x-admin.button type="submit" variant="primary" size="sm">Simpan Default</x-admin.button>
                </form>
                <p class="text-[11px] text-[#57534E]">Berlaku untuk kategori yang belum memiliki tarif komisi khusus.</p>
            </x-admin.card>
        </div>

        {{-- Komisi per Kategori --}}
        <x-admin.card :padded="false" class="overflow-hidden">
            <form method="GET" action="{{ route('admin.commissions.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2.5">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari kategori..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">
                <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-44 text-xs">
                    <option value="">Semua Tarif</option>
                    <option value="custom" @selected(request('status') === 'custom')>Tarif Khusus</option>
                    <option value="default" @selected(request('status') === 'default')>Ikut Default</option>
                </select>
                <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                <x-admin.button :href="route('admin.commissions.index')" variant="outline" size="sm">Reset</x-admin.button>
            </form>

            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[640px] text-left text-xs sm:text-sm">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Jumlah Produk</th>
                            <th class="px-4 py-3">Tarif Berlaku</th>
                            <th class="px-4 py-3 text-right">Ubah Komisi (%)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($categories as $cat)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3 font-bold text-[#1F2937]">{{ $cat->name }}</td>
                                <td class="px-4 py-3 text-[#57534E]">{{ $cat->products_count }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-tag :tone="is_null($cat->commission_rate) ? 'neutral' : 'blue'">
                                        {{ is_null($cat->commission_rate) ? "Default ({$defaultRate}%)" : $cat->commission_rate . '%' }}
                                    </x-ui.status-tag>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST"
                                          action="{{ route('admin.commissions.category', $cat) }}"
                                          onsubmit="return confirm('Ubah komisi kategori {{ $cat->name }}?')"
                                          class="inline-flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="number"
                                               step="0.1"
                                               min="0"
                                               max="50"
                                               name="commission_rate"
                                               value="{{ $cat->commission_rate }}"
                                               placeholder="{{ $defaultRate }}"
                                               class="foodora-input !min-h-[34px] !rounded-[6px] w-24 text-xs">
                                        <x-admin.button type="submit" variant="secondary" size="sm">Simpan</x-admin.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-4 py-10 text-center text-xs text-[#57534E]">Tidak ada kategori.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($categories->hasPages())
                <div class="p-4 border-t border-[#E7E5E4]">
                    {{ $categories->links() }}
                </div>
            @endif
        </x-admin.card>
    </div>
</x-app-layout>
