<x-app-layout title="Laporan & Pengaturan — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Laporan & Pengaturan Marketplace</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Ringkasan penjualan, peringkat toko terlaris, log aktivitas admin, dan pengaturan umum.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Ringkasan Penjualan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-admin.card>
                <p class="text-xs font-semibold text-[#57534E]">Total Pesanan</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-1.5">{{ number_format($summary['total_orders'], 0, ',', '.') }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold text-[#57534E]">Pesanan Lunas</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-1.5">{{ number_format($summary['paid_orders'], 0, ',', '.') }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold text-[#57534E]">Nilai Penjualan Lunas</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-1.5">Rp{{ number_format($summary['gross_sales'], 0, ',', '.') }}</p>
            </x-admin.card>
            <x-admin.card>
                <p class="text-xs font-semibold text-[#57534E]">Total Komisi Platform</p>
                <p class="text-2xl font-extrabold text-[#166534] mt-1.5">Rp{{ number_format($summary['total_commission'], 0, ',', '.') }}</p>
            </x-admin.card>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Tabel Toko Terlaris --}}
            <x-admin.card :padded="false" class="lg:col-span-7 overflow-hidden">
                <div class="p-4 border-b border-[#E7E5E4]">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Toko Terlaris</h2>
                </div>

                <form method="GET" action="{{ route('admin.reports.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari nama toko atau kota..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">
                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-36 text-xs">
                        <option value="">Semua Status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    </select>
                    <x-admin.button type="submit" variant="primary" size="sm">Filter</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[560px] text-left text-xs">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Toko</th>
                                <th class="px-4 py-3">Kota</th>
                                <th class="px-4 py-3">Pesanan Selesai</th>
                                <th class="px-4 py-3 text-right">Total Penjualan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($topShops as $shop)
                                <tr class="hover:bg-[#F5F7FA]">
                                    <td class="px-4 py-3 font-bold text-[#0B1930]">{{ $shop->name }}</td>
                                    <td class="px-4 py-3 text-[#57534E]">{{ $shop->city ?? '-' }}</td>
                                    <td class="px-4 py-3 font-semibold">{{ $shop->completed_orders_count }}</td>
                                    <td class="px-4 py-3 text-right font-extrabold text-[#0B1930]">
                                        Rp{{ number_format((int) ($shop->total_sales ?? 0), 0, ',', '.') }}
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="4" class="px-4 py-8 text-center text-[#57534E]">Belum ada data penjualan toko.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($topShops->hasPages())
                    <div class="p-4 border-t border-[#E7E5E4]">{{ $topShops->links() }}</div>
                @endif
            </x-admin.card>

            {{-- Pengaturan Umum Marketplace --}}
            <x-admin.card class="lg:col-span-5 space-y-4">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Pengaturan Umum Marketplace</h2>

                <form method="POST"
                      action="{{ route('admin.settings.update') }}"
                      onsubmit="return confirm('Simpan perubahan pengaturan umum marketplace?')"
                      class="space-y-3.5">
                    @csrf
                    @method('PUT')

                    <x-ui.field label="Nama Marketplace" name="marketplace_name">
                        <input type="text" name="marketplace_name" value="{{ old('marketplace_name', $settings['marketplace_name']) }}" required class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                    </x-ui.field>

                    <x-ui.field label="Email Bantuan" name="support_email">
                        <input type="email" name="support_email" value="{{ old('support_email', $settings['support_email']) }}" required class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                    </x-ui.field>

                    <label class="flex items-center gap-2.5 p-3 rounded-[6px] bg-[#F5F7FA] border border-[#E7E5E4] cursor-pointer text-xs">
                        <input type="checkbox"
                               name="maintenance_mode"
                               value="1"
                               @checked($settings['maintenance_mode'] === '1')
                               class="rounded border-[#A8A29E] text-[#0B1930]">
                        <div>
                            <span class="font-bold text-[#0B1930] block">Mode Pemeliharaan</span>
                            <span class="text-[#57534E]">Tandai status pemeliharaan marketplace</span>
                        </div>
                    </label>

                    <x-admin.button type="submit" variant="primary" size="md" class="w-full">
                        Simpan Pengaturan
                    </x-admin.button>
                </form>
            </x-admin.card>
        </div>

        {{-- Log Aktivitas Sensitif Admin --}}
        <x-admin.card :padded="false" class="overflow-hidden">
            <div class="p-4 border-b border-[#E7E5E4]">
                <h2 class="text-sm font-extrabold text-[#0B1930]">Log Aktivitas Admin Terbaru</h2>
                <p class="text-xs text-[#57534E]">Rekam jejak aksi sensitif (siapa, kapan, apa)</p>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Admin</th>
                            <th class="px-4 py-3">Aksi</th>
                            <th class="px-4 py-3">Keterangan</th>
                            <th class="px-4 py-3">Waktu</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($activityLogs as $log)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3 font-bold text-[#0B1930]">{{ $log->admin?->name ?? 'Admin' }}</td>
                                <td class="px-4 py-3"><x-ui.status-tag tone="neutral">{{ $log->action }}</x-ui.status-tag></td>
                                <td class="px-4 py-3 text-[#1F2937]">{{ $log->description }}</td>
                                <td class="px-4 py-3 text-[#57534E]">{{ $log->created_at?->format('d M Y, H:i') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-8 text-center text-[#57534E]">Belum ada aktivitas tercatat.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-admin.card>
    </div>
</x-app-layout>
