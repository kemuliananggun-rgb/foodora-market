<x-app-layout title="Pencarian Global Admin — Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Hasil Pencarian Global</h1>
            <p class="text-xs text-[#57534E] mt-0.5">
                Kata kunci: <strong class="text-[#0B1930]">{{ $q !== '' ? $q : '-' }}</strong>
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <x-admin.card class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Pengguna ({{ $users->count() }})</h2>
                    <a href="{{ route('admin.users.index', ['search' => $q]) }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                </div>
                @forelse ($users as $u)
                    <div class="py-2 border-t border-[#E7E5E4] flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-[#1F2937]">{{ $u->name }}</p>
                            <p class="text-[#57534E]">{{ $u->email }}</p>
                        </div>
                        <x-ui.status-tag tone="neutral">{{ $u->roles->pluck('name')->implode(', ') ?: 'customer' }}</x-ui.status-tag>
                    </div>
                @empty
                    <p class="text-xs text-[#57534E]">Tidak ada pengguna ditemukan.</p>
                @endforelse
            </x-admin.card>

            <x-admin.card class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Toko ({{ $shops->count() }})</h2>
                    <a href="{{ route('admin.shops.index', ['search' => $q]) }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                </div>
                @forelse ($shops as $s)
                    <div class="py-2 border-t border-[#E7E5E4] flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-[#1F2937]">{{ $s->name }}</p>
                            <p class="text-[#57534E]">{{ $s->city ?? '-' }}</p>
                        </div>
                        <x-ui.status-tag :tone="$s->is_active ? 'success' : 'neutral'">{{ $s->is_active ? 'Aktif' : 'Pending' }}</x-ui.status-tag>
                    </div>
                @empty
                    <p class="text-xs text-[#57534E]">Tidak ada toko ditemukan.</p>
                @endforelse
            </x-admin.card>

            <x-admin.card class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Produk ({{ $products->count() }})</h2>
                    <a href="{{ route('admin.products.index', ['search' => $q]) }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                </div>
                @forelse ($products as $p)
                    <div class="py-2 border-t border-[#E7E5E4] flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-[#1F2937]">{{ $p->name }}</p>
                            <p class="text-[#57534E]">{{ $p->shop?->name }}</p>
                        </div>
                        <span class="font-bold text-[#0B1930]">Rp{{ number_format($p->price, 0, ',', '.') }}</span>
                    </div>
                @empty
                    <p class="text-xs text-[#57534E]">Tidak ada produk ditemukan.</p>
                @endforelse
            </x-admin.card>

            <x-admin.card class="space-y-3">
                <div class="flex items-center justify-between">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Transaksi ({{ $orders->count() }})</h2>
                    <a href="{{ route('admin.orders.index', ['search' => $q]) }}" class="text-xs font-bold text-[#34547C] hover:underline">Lihat semua</a>
                </div>
                @forelse ($orders as $o)
                    <div class="py-2 border-t border-[#E7E5E4] flex items-center justify-between text-xs">
                        <div>
                            <p class="font-bold text-[#1F2937]">{{ $o->invoice_number }}</p>
                            <p class="text-[#57534E]">{{ $o->user?->name }}</p>
                        </div>
                        <a href="{{ route('admin.orders.show', $o) }}" class="font-bold text-[#34547C] hover:underline">
                            Rp{{ number_format($o->grand_total, 0, ',', '.') }}
                        </a>
                    </div>
                @empty
                    <p class="text-xs text-[#57534E]">Tidak ada transaksi ditemukan.</p>
                @endforelse
            </x-admin.card>
        </div>
    </div>
</x-app-layout>
