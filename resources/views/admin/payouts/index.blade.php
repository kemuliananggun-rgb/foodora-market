<x-app-layout title="Pencairan Dana — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Pencairan Dana Seller</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Setujui atau tolak pengajuan penarikan saldo seller.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        <x-admin.card :padded="false" class="overflow-hidden">
            <form method="GET" action="{{ route('admin.payouts.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2.5">
                <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari toko, bank, atau rekening..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[180px] text-xs">
                <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                    <option value="">Semua Status</option>
                    <option value="pending" @selected(request('status') === 'pending')>Diajukan</option>
                    <option value="approved" @selected(request('status') === 'approved')>Disetujui</option>
                    <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                </select>
                <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                <x-admin.button :href="route('admin.payouts.index')" variant="outline" size="sm">Reset</x-admin.button>
            </form>

            <div class="w-full overflow-x-auto">
                <table class="w-full min-w-[780px] text-left text-xs sm:text-sm">
                    <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                        <tr>
                            <th class="px-4 py-3">Toko</th>
                            <th class="px-4 py-3">Nominal</th>
                            <th class="px-4 py-3">Bank & Rekening</th>
                            <th class="px-4 py-3">Tanggal</th>
                            <th class="px-4 py-3">Status</th>
                            <th class="px-4 py-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E7E5E4]">
                        @forelse ($rows as $payout)
                            <tr class="hover:bg-[#F5F7FA]">
                                <td class="px-4 py-3">
                                    <div class="font-bold text-[#0B1930]">{{ $payout->shop?->name ?? '-' }}</div>
                                    <div class="text-[11px] text-[#57534E]">Saldo toko: Rp{{ number_format($payout->shop?->balance ?? 0, 0, ',', '.') }}</div>
                                </td>
                                <td class="px-4 py-3 font-extrabold text-[#0B1930]">
                                    Rp{{ number_format($payout->amount, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    <div class="font-bold text-[#1F2937]">{{ strtoupper($payout->bank_name) }} — {{ $payout->account_number }}</div>
                                    <div class="text-[#57534E]">a.n. {{ $payout->account_name }}</div>
                                </td>
                                <td class="px-4 py-3 text-xs text-[#57534E]">{{ $payout->created_at?->format('d M Y, H:i') }}</td>
                                <td class="px-4 py-3">
                                    <x-ui.status-tag :tone="$payout->status === 'approved' ? 'success' : ($payout->status === 'rejected' ? 'danger' : 'neutral')">
                                        {{ $payout->status_label }}
                                    </x-ui.status-tag>
                                </td>
                                <td class="px-4 py-3 text-right">
                                    @if ($payout->status === 'pending')
                                        <div class="inline-flex items-center gap-2">
                                            <form method="POST"
                                                  action="{{ route('admin.payouts.approve', $payout) }}"
                                                  onsubmit="return confirm('Setujui pencairan dana Rp{{ number_format($payout->amount, 0, ',', '.') }} untuk {{ $payout->shop?->name }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <x-admin.button type="submit" variant="primary" size="sm">Setujui</x-admin.button>
                                            </form>

                                            <form method="POST"
                                                  action="{{ route('admin.payouts.reject', $payout) }}"
                                                  onsubmit="return confirm('Tolak pengajuan pencairan dana ini?')">
                                                @csrf
                                                @method('PATCH')
                                                <input type="text"
                                                       name="admin_note"
                                                       maxlength="2000"
                                                       placeholder="Catatan penolakan"
                                                       aria-label="Catatan penolakan"
                                                       class="foodora-input !min-h-[34px] !rounded-[6px] text-xs">
                                                <x-admin.button type="submit" variant="danger" size="sm">Tolak</x-admin.button>
                                            </form>
                                        </div>
                                    @else
                                        <span class="text-xs text-[#57534E]">Diproses {{ $payout->processed_at?->format('d M Y') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-4 py-10 text-center text-xs text-[#57534E]">Belum ada pengajuan pencairan dana.</td>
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
