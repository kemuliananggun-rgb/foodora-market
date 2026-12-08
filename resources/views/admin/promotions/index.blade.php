<x-app-layout title="Voucher & Flash Sale — Admin Foodora Market">
    <div class="space-y-5" x-data="{ showVoucherForm: false, showFlashForm: false }">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Voucher & Flash Sale</h1>
                <p class="text-xs text-[#57534E] mt-0.5">Kelola kode voucher pelanggan dan banner promo Flash Sale / Gratis Ongkir.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <x-admin.button type="button" @click="showVoucherForm = !showVoucherForm" variant="primary" size="sm">
                    + Buat Voucher
                </x-admin.button>
                <x-admin.button type="button" @click="showFlashForm = !showFlashForm" variant="secondary" size="sm">
                    + Buat Flash Sale
                </x-admin.button>
            </div>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Form Buat Voucher --}}
        <x-admin.card x-show="showVoucherForm" x-cloak class="space-y-4">
            <h2 class="text-sm font-extrabold text-[#0B1930]">Buat Voucher Baru</h2>
            <form method="POST" action="{{ route('admin.vouchers.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                @csrf
                <x-ui.field label="Kode Voucher" name="code">
                    <input type="text" name="code" required placeholder="HEMAT20" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs uppercase">
                </x-ui.field>
                <x-ui.field label="Nama Voucher" name="name">
                    <input type="text" name="name" required placeholder="Diskon Akhir Pekan" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Tipe" name="type">
                    <select name="type" required class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                        <option value="fixed">Potongan Nominal (Rp)</option>
                        <option value="percent">Persentase (%)</option>
                        <option value="free_shipping">Gratis Ongkir</option>
                    </select>
                </x-ui.field>
                <x-ui.field label="Nilai (Rp atau %)" name="value">
                    <input type="number" name="value" required min="1" placeholder="15000" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Maks. Diskon (Opsional)" name="max_discount">
                    <input type="number" name="max_discount" min="0" placeholder="20000" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Min. Belanja (Rp)" name="min_purchase">
                    <input type="number" name="min_purchase" required min="0" value="0" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Kuota (Opsional)" name="quota">
                    <input type="number" name="quota" min="1" placeholder="100" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Berakhir Pada" name="ends_at">
                    <input type="datetime-local" name="ends_at" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <div class="sm:col-span-2 lg:col-span-4 flex justify-end">
                    <x-admin.button type="submit" variant="primary" size="md">Simpan Voucher</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        {{-- Form Buat Flash Sale --}}
        <x-admin.card x-show="showFlashForm" x-cloak class="space-y-4">
            <h2 class="text-sm font-extrabold text-[#0B1930]">Buat Flash Sale / Banner Promo</h2>
            <form method="POST" action="{{ route('admin.flash-sales.store') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                @csrf
                <x-ui.field label="Jenis Promo" name="type">
                    <select name="type" required class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                        <option value="flash_sale">Flash Sale</option>
                        <option value="free_shipping">Gratis Ongkir</option>
                    </select>
                </x-ui.field>
                <x-ui.field label="Label Badge" name="badge">
                    <input type="text" name="badge" required placeholder="FLASH SALE" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Judul Promo" name="title">
                    <input type="text" name="title" required placeholder="Promo Makan Siang Hemat" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Subjudul" name="subtitle">
                    <input type="text" name="subtitle" placeholder="Berlaku untuk toko pilihan" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <x-ui.field label="Berakhir Pada" name="ends_at">
                    <input type="datetime-local" name="ends_at" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                </x-ui.field>
                <div class="sm:col-span-2 lg:col-span-5 flex justify-end">
                    <x-admin.button type="submit" variant="primary" size="md">Simpan Promo</x-admin.button>
                </div>
            </form>
        </x-admin.card>

        {{-- Filter Umum --}}
        <x-admin.card class="!p-3">
            <form method="GET" action="{{ route('admin.promotions.index') }}" class="flex flex-wrap gap-2">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari kode voucher atau judul promo..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[180px] text-xs">
                <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>
                <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                <x-admin.button :href="route('admin.promotions.index')" variant="outline" size="sm">Reset</x-admin.button>
            </form>
        </x-admin.card>

        {{-- Tabel Voucher --}}
        <x-admin.card :padded="false" class="overflow-hidden">
            <div class="p-4 border-b border-[#E7E5E4]">
                <h2 class="text-sm font-extrabold text-[#0B1930]">Daftar Voucher</h2>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[700px] text-left text-xs">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Kode</th>
                            <th class="px-4 py-3">Nama & Manfaat</th>
                            <th class="px-4 py-3">Min. Belanja</th>
                            <th class="px-4 py-3">Terpakai</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($vouchers as $v)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3 font-extrabold text-[#0B1930]">{{ $v->code }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#1F2937]">{{ $v->name }}</div>
                                    <div class="text-[#57534E]">{{ $v->summary_label }}</div>
                                </td>
                                <td class="px-4 py-3">Rp{{ number_format($v->min_purchase, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $v->used_count }} / {{ $v->quota ?? '∞' }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-tag :tone="$v->is_active ? 'success' : 'danger'">
                                        {{ $v->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.status-tag>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.vouchers.toggle', $v) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-admin.button type="submit" :variant="$v->is_active ? 'danger' : 'primary'" size="sm">
                                            {{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-admin.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-[#57534E]">Belum ada voucher.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($vouchers->hasPages())
                <div class="p-4 border-t border-[#E7E5E4]">{{ $vouchers->links() }}</div>
            @endif
        </x-admin.card>

        {{-- Daftar Flash Sale --}}
        <x-admin.card :padded="false" class="overflow-hidden">
            <div class="p-4 border-b border-[#E7E5E4]">
                <h2 class="text-sm font-extrabold text-[#0B1930]">Daftar Flash Sale & Promo Banner</h2>
            </div>
            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[680px] text-left text-xs">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Judul</th>
                            <th class="px-4 py-3">Tipe</th>
                            <th class="px-4 py-3">Berakhir Pada</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($flashSales as $fs)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#0B1930]">{{ $fs->title }}</div>
                                    <div class="text-[#57534E]">{{ $fs->badge }}</div>
                                </td>
                                <td class="px-4 py-3">{{ $fs->type === 'flash_sale' ? 'Flash Sale' : 'Gratis Ongkir' }}</td>
                                <td class="px-4 py-3 text-[#57534E]">{{ $fs->ends_at?->format('d M Y, H:i') ?? '-' }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-tag :tone="$fs->is_active ? 'success' : 'danger'">
                                        {{ $fs->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.status-tag>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('admin.flash-sales.toggle', $fs) }}">
                                        @csrf
                                        @method('PATCH')
                                        <x-admin.button type="submit" :variant="$fs->is_active ? 'danger' : 'primary'" size="sm">
                                            {{ $fs->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-admin.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-8 text-center text-[#57534E]">Belum ada promo flash sale.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($flashSales->hasPages())
                <div class="p-4 border-t border-[#E7E5E4]">{{ $flashSales->links() }}</div>
            @endif
        </x-admin.card>
    </div>
</x-app-layout>
