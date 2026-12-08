<x-app-layout title="Kategori — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Kategori Produk</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Kelola kategori marketplace, atur persentase komisi khusus per kategori, dan unggah ikon kategori.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Form Tambah Kategori dengan Unggah Ikon --}}
            <x-admin.card class="lg:col-span-4 space-y-4">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Tambah Kategori Baru</h2>

                <form method="POST" action="{{ route('admin.categories.store') }}" enctype="multipart/form-data" class="space-y-3.5">
                    @csrf
                    <x-ui.field label="Nama Kategori" name="name">
                        <input type="text" name="name" value="{{ old('name') }}" required maxlength="100" placeholder="Contoh: Paket Hemat" class="foodora-input !rounded-[6px] !min-h-[38px] text-xs">
                    </x-ui.field>

                    <x-ui.field label="Komisi Khusus (%) — Opsional" name="commission_rate">
                        <input type="number" step="0.1" min="0" max="50" name="commission_rate" value="{{ old('commission_rate') }}" placeholder="Kosongkan untuk komisi default" class="foodora-input !rounded-[6px] !min-h-[38px] text-xs">
                    </x-ui.field>

                    <x-ui.field label="Unggah Ikon Kategori (PNG/JPG/SVG)" name="icon_file">
                        <input type="file" name="icon_file" accept="image/*" class="text-xs text-[#57534E] file:mr-3 file:py-1.5 file:px-3 file:rounded-[6px] file:border-0 file:bg-[#E3EAF3] file:text-[#0B1930] file:font-semibold">
                    </x-ui.field>

                    <x-admin.button type="submit" variant="primary" size="md" class="w-full">
                        Simpan Kategori
                    </x-admin.button>
                </form>
            </x-admin.card>

            {{-- Tabel Kategori --}}
            <x-admin.card :padded="false" class="lg:col-span-8 overflow-hidden">
                <form method="GET" action="{{ route('admin.categories.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari kategori..."
                           class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">

                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-44 text-xs">
                        <option value="">Semua Kategori</option>
                        <option value="has_products" @selected(request('status') === 'has_products')>Memiliki Produk</option>
                        <option value="empty" @selected(request('status') === 'empty')>Belum Ada Produk</option>
                    </select>

                    <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    <x-admin.button :href="route('admin.categories.index')" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full text-left text-xs sm:text-sm">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                            <tr>
                                <th class="px-3.5 py-3">Ikon</th>
                                <th class="px-3.5 py-3">Nama Kategori</th>
                                <th class="px-3.5 py-3">Komisi (%)</th>
                                <th class="px-3.5 py-3">Produk</th>
                                <th class="px-3.5 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($rows as $cat)
                                <tr x-data="{ editing: false }" class="hover:bg-[#F5F7FA] align-top">
                                    <td class="px-3.5 py-3">
                                        <div class="w-9 h-9 rounded-[6px] bg-[#E3EAF3] text-[#0B1930] flex items-center justify-center overflow-hidden">
                                            @if ($cat->icon_path)
                                                <img src="{{ asset('storage/' . $cat->icon_path) }}" alt="{{ $cat->name }}" class="w-full h-full object-cover">
                                            @else
                                                <x-ui.category-icon :slug="$cat->slug" class="w-4 h-4" />
                                            @endif
                                        </div>
                                    </td>
                                    <td class="px-3.5 py-3">
                                        <div class="font-bold text-[#1F2937]">{{ $cat->name }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $cat->slug }}</div>
                                    </td>
                                    <td class="px-3.5 py-3">
                                        @if ($cat->commission_rate !== null)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-[5px] text-xs font-extrabold bg-[#EAF0F8] text-[#0B1930]">
                                                {{ rtrim(rtrim(number_format((float) $cat->commission_rate, 2, '.', ''), '0'), '.') }}%
                                            </span>
                                        @else
                                            <span class="text-[11px] text-[#57534E] italic">Default</span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-3 font-bold text-[#0B1930] whitespace-nowrap">
                                        {{ $cat->products_count }} produk
                                    </td>
                                    <td class="px-3.5 py-3 text-right">
                                        <div x-show="!editing" class="inline-flex items-center justify-end gap-1.5">
                                            <x-admin.button type="button" variant="outline" size="sm" @click="editing = true">
                                                Edit
                                            </x-admin.button>

                                            <form method="POST"
                                                  action="{{ route('admin.categories.destroy', $cat->id) }}"
                                                  onsubmit="return confirm('Yakin ingin menghapus kategori {{ addslashes($cat->name) }}?')"
                                                  class="inline">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit"
                                                        class="inline-flex items-center justify-center px-2.5 py-1.5 rounded-[6px] text-xs font-bold border border-red-200 bg-red-50 text-red-700 hover:bg-red-100 transition">
                                                    Hapus
                                                </button>
                                            </form>
                                        </div>

                                        <form x-show="editing" x-cloak method="POST" action="{{ route('admin.categories.update', $cat->id) }}" enctype="multipart/form-data" class="bg-white border border-[#E7E5E4] rounded-[8px] p-3 text-left space-y-2.5 shadow-sm min-w-[220px]">
                                            @csrf
                                            @method('PATCH')

                                            <div>
                                                <label class="block text-[11px] font-bold text-[#0B1930] mb-1">Nama Kategori</label>
                                                <input type="text" name="name" value="{{ $cat->name }}" required maxlength="100" class="foodora-input !min-h-[34px] !rounded-[6px] w-full text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold text-[#0B1930] mb-1">Komisi (%) — Kosongkan = Default</label>
                                                <input type="number" step="0.1" min="0" max="50" name="commission_rate" value="{{ $cat->commission_rate }}" placeholder="Contoh: 5" class="foodora-input !min-h-[34px] !rounded-[6px] w-full text-xs">
                                            </div>

                                            <div>
                                                <label class="block text-[11px] font-bold text-[#0B1930] mb-1">Ganti Ikon (Opsional)</label>
                                                <input type="file" name="icon_file" accept="image/*" class="text-[11px] w-full text-[#57534E]">
                                            </div>

                                            <div class="flex items-center justify-end gap-1.5 pt-1">
                                                <x-admin.button type="button" variant="outline" size="sm" @click="editing = false">
                                                    Batal
                                                </x-admin.button>
                                                <x-admin.button type="submit" variant="primary" size="sm">
                                                    Simpan
                                                </x-admin.button>
                                            </div>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-xs text-[#57534E]">Belum ada kategori.</td>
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
        </div>
    </div>
</x-app-layout>