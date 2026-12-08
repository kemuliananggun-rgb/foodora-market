<x-app-layout title="Pengguna & Seller — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Pengguna & Seller</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Kelola akun pelanggan, seller, dan administrator.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        <div class="grid grid-cols-1 {{ $detailUser ? 'lg:grid-cols-12' : '' }} gap-4 items-start">
            <x-admin.card :padded="false" class="{{ $detailUser ? 'lg:col-span-8' : '' }} overflow-hidden">
                {{-- Pencarian & Filter --}}
                <form method="GET" action="{{ route('admin.users.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap items-center gap-2.5">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nama atau email..."
                           class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[180px] text-xs">

                    <select name="role" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                        <option value="">Semua Role</option>
                        <option value="customer" @selected(request('role') === 'customer')>Pelanggan</option>
                        <option value="vendor" @selected(request('role') === 'vendor')>Seller</option>
                        <option value="admin" @selected(request('role') === 'admin')>Admin</option>
                    </select>

                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-36 text-xs">
                        <option value="">Semua Status</option>
                        <option value="active" @selected(request('status') === 'active')>Aktif</option>
                        <option value="blocked" @selected(request('status') === 'blocked')>Diblokir</option>
                    </select>

                    <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    <x-admin.button :href="route('admin.users.index')" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-xs sm:text-sm">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Nama</th>
                                <th class="px-4 py-3">Email</th>
                                <th class="px-4 py-3">Role</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($rows as $row)
                                <tr class="hover:bg-[#F5F7FA]">
                                    <td class="px-4 py-3 font-bold text-[#1F2937]">{{ $row->name }}</td>
                                    <td class="px-4 py-3 text-[#57534E]">{{ $row->email }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag tone="neutral">
                                            {{ $row->roles->pluck('name')->implode(', ') ?: 'customer' }}
                                        </x-ui.status-tag>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag :tone="$row->is_blocked ? 'danger' : 'success'">
                                            {{ $row->is_blocked ? 'Diblokir' : 'Aktif' }}
                                        </x-ui.status-tag>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            <x-admin.button :href="route('admin.users.index', array_merge(request()->query(), ['detail' => $row->id]))" variant="secondary" size="sm">
                                                Detail
                                            </x-admin.button>

                                            @if ((int) $row->id !== (int) auth()->id() && !$row->hasRole('admin'))
                                                <form method="POST"
                                                      action="{{ route('admin.users.destroy', $row) }}"
                                                      onsubmit="return confirm('Yakin ingin menghapus pengguna ini? Tindakan ini tidak dapat dibatalkan.')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit"
                                                            class="inline-flex items-center justify-center px-3 py-1.5 rounded-md text-xs font-semibold bg-red-50 text-red-700 border border-red-200 hover:bg-red-100 transition">
                                                        Hapus
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-xs text-[#57534E]">Pengguna tidak ditemukan.</td>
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

            @if ($detailUser)
                <x-admin.card class="lg:col-span-4 space-y-4">
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E7E5E4]">
                        <div>
                            <h2 class="text-sm font-extrabold text-[#0B1930]">Detail Pengguna</h2>
                            <p class="text-xs text-[#57534E]">{{ $detailUser->email }}</p>
                        </div>
                        <a href="{{ route('admin.users.index', request()->except('detail')) }}" class="text-xs font-bold text-[#57534E] hover:text-[#0B1930]">
                            Tutup
                        </a>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between">
                            <span class="text-[#57534E]">Nama</span>
                            <strong class="text-[#1F2937]">{{ $detailUser->name }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#57534E]">Role</span>
                            <strong class="text-[#0B1930]">{{ $detailUser->roles->pluck('name')->implode(', ') ?: 'customer' }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#57534E]">Status Akun</span>
                            <x-ui.status-tag :tone="$detailUser->is_blocked ? 'danger' : 'success'">
                                {{ $detailUser->is_blocked ? 'Diblokir' : 'Aktif' }}
                            </x-ui.status-tag>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#57534E]">Total Pesanan</span>
                            <strong class="text-[#1F2937]">{{ $detailUser->orders_count }}</strong>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#57534E]">Bergabung</span>
                            <span class="text-[#1F2937]">{{ $detailUser->created_at?->format('d M Y') }}</span>
                        </div>
                        @if ($detailUser->shop)
                            <div class="flex justify-between pt-2 border-t border-[#E7E5E4]">
                                <span class="text-[#57534E]">Toko</span>
                                <strong class="text-[#0B1930]">{{ $detailUser->shop->name }}</strong>
                            </div>
                        @endif
                    </div>

                    @if ((int) $detailUser->id !== (int) auth()->id())
                        <form method="POST"
                              action="{{ route('admin.users.toggle-block', $detailUser) }}"
                              onsubmit="return confirm('{{ $detailUser->is_blocked ? 'Buka blokir akun ini?' : 'Yakin ingin memblokir akun ini? Pengguna tidak akan bisa masuk.' }}')"
                              class="pt-3 border-t border-[#E7E5E4]">
                            @csrf
                            @method('PATCH')
                            <x-admin.button type="submit"
                                            :variant="$detailUser->is_blocked ? 'success' : 'danger'"
                                            size="md"
                                            class="w-full">
                                {{ $detailUser->is_blocked ? 'Buka Blokir Akun' : 'Blokir Akun' }}
                            </x-admin.button>
                        </form>
                    @endif
                </x-admin.card>
            @endif
        </div>
    </div>
</x-app-layout>
