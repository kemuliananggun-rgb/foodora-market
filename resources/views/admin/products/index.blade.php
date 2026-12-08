<x-app-layout title="Produk — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Produk Marketplace</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Semua produk dari seluruh toko yang terdaftar.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        <x-admin.card :padded="false" class="overflow-hidden">
            <form method="GET" action="{{ route('admin.products.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap items-center gap-2.5">
                <input type="search"
                       name="search"
                       value="{{ request('search') }}"
                       placeholder="Cari nama produk atau toko..."
                       class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[180px] text-xs">

                <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Nonaktif</option>
                </select>

                <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                <x-admin.button :href="route('admin.products.index')" variant="outline" size="sm">Reset</x-admin.button>
            </form>

            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[760px] text-left text-xs sm:text-sm">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Produk</th>
                            <th class="px-4 py-3">Toko</th>
                            <th class="px-4 py-3">Kategori</th>
                            <th class="px-4 py-3">Harga</th>
                            <th class="px-4 py-3">Stok</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($rows as $product)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <div class="w-10 h-10 rounded-[6px] bg-[#E3EAF3] overflow-hidden shrink-0">
                                            @if ($product->image)
                                                <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                            @endif
                                        </div>
                                        <span class="font-bold text-[#1F2937]">{{ $product->name }}</span>
                                    </div>
                                </td>
                                <td class="px-4 py-3 text-[#57534E]">{{ $product->shop?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-[#57534E]">{{ $product->category?->name ?? '-' }}</td>
                                <td class="px-4 py-3 font-bold text-[#0B1930]">Rp{{ number_format($product->price, 0, ',', '.') }}</td>
                                <td class="px-4 py-3">{{ $product->stock }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-tag :tone="$product->is_active ? 'success' : 'danger'">
                                        {{ $product->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </x-ui.status-tag>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST"
                                          action="{{ route('admin.products.toggle', $product->id) }}"
                                          onsubmit="return confirm('{{ $product->is_active ? 'Nonaktifkan produk ini dari katalog?' : 'Aktifkan kembali produk ini?' }}')">
                                        @csrf
                                        @method('PATCH')
                                        <x-admin.button type="submit" :variant="$product->is_active ? 'danger' : 'primary'" size="sm">
                                            {{ $product->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </x-admin.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-10 text-center text-xs text-[#57534E]">Belum ada data produk.</td>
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
</x-app-layout>
