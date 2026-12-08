<x-app-layout title="Retur & Pengaduan — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Retur & Pengaduan</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Tinjau kasus komplain atau retur beserta bukti foto, lalu proses refund pembeli atau tolak.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
            {{-- Daftar Kasus --}}
            <x-admin.card :padded="false" class="lg:col-span-7 overflow-hidden">
                <form method="GET" action="{{ route('admin.complaints.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                    <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari invoice, pembeli, atau alasan..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">
                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                        <option value="">Semua Status</option>
                        <option value="open" @selected(request('status') === 'open')>Menunggu</option>
                        <option value="resolved" @selected(request('status') === 'resolved')>Selesai / Refund</option>
                        <option value="rejected" @selected(request('status') === 'rejected')>Ditolak</option>
                    </select>
                    <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    <x-admin.button :href="route('admin.complaints.index')" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[580px] text-left text-xs">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Kasus</th>
                                <th class="px-4 py-3">Pembeli & Toko</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($rows as $row)
                                @php $isSel = $selected && $selected->id === $row->id; @endphp
                                <tr class="{{ $isSel ? 'bg-[#EAF0F8]' : 'hover:bg-[#F5F7FA]' }}">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#0B1930]">{{ $row->order?->invoice_number }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $row->type_label }} • {{ $row->reason }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-[#1F2937]">{{ $row->user?->name ?? '-' }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $row->shopOrder?->shop?->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag :tone="$row->status === 'resolved' ? 'success' : ($row->status === 'rejected' ? 'danger' : 'neutral')">
                                            {{ $row->status_label }}
                                        </x-ui.status-tag>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <x-admin.button :href="route('admin.complaints.index', array_merge(request()->query(), ['complaint_id' => $row->id]))" :variant="$isSel ? 'primary' : 'secondary'" size="sm">
                                            Detail
                                        </x-admin.button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-10 text-center text-[#57534E]">Belum ada pengaduan atau retur.</td>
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

            {{-- Panel Detail Kasus --}}
            <x-admin.card class="lg:col-span-5 space-y-4">
                @if ($selected)
                    <div class="flex items-start justify-between gap-2 pb-3 border-b border-[#E7E5E4]">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-wider text-[#34547C]">{{ $selected->type_label }}</p>
                            <h2 class="text-base font-extrabold text-[#0B1930] mt-0.5">{{ $selected->reason }}</h2>
                        </div>
                        <x-ui.status-tag :tone="$selected->status === 'resolved' ? 'success' : ($selected->status === 'rejected' ? 'danger' : 'neutral')">
                            {{ $selected->status_label }}
                        </x-ui.status-tag>
                    </div>

                    <div class="space-y-2 text-xs">
                        <div class="flex justify-between"><span class="text-[#57534E]">Invoice</span><strong>{{ $selected->order?->invoice_number }}</strong></div>
                        <div class="flex justify-between"><span class="text-[#57534E]">Pembeli</span><strong>{{ $selected->user?->name }}</strong></div>
                        <div class="flex justify-between"><span class="text-[#57534E]">Toko</span><strong>{{ $selected->shopOrder?->shop?->name }}</strong></div>
                        <div class="flex justify-between"><span class="text-[#57534E]">Nilai Paket</span><strong>Rp{{ number_format(($selected->shopOrder?->subtotal ?? 0) + ($selected->shopOrder?->shipping_cost ?? 0), 0, ',', '.') }}</strong></div>
                    </div>

                    <div class="p-3 rounded-[6px] bg-[#F5F7FA] border border-[#E7E5E4] text-xs text-[#1F2937]">
                        {{ $selected->description }}
                    </div>

                    @if ($selected->photo_path)
                        <div class="space-y-1.5">
                            <p class="text-xs font-bold text-[#0B1930]">Bukti Foto Pembeli</p>
                            <a href="{{ asset('storage/' . $selected->photo_path) }}" target="_blank">
                                <img src="{{ asset('storage/' . $selected->photo_path) }}" alt="Bukti foto" class="w-full max-h-52 object-cover rounded-[6px] border border-[#E7E5E4]">
                            </a>
                        </div>
                    @endif

                    @if (!in_array($selected->status, ['resolved', 'rejected'], true))
                        @php
                            $defaultRefund = (int) (($selected->shopOrder?->subtotal ?? 0) + ($selected->shopOrder?->shipping_cost ?? 0));
                        @endphp
                        <div class="pt-3 border-t border-[#E7E5E4] space-y-3">
                            <form method="POST"
                                  action="{{ route('admin.complaints.refund', $selected) }}"
                                  onsubmit="return confirm('Proses refund dana untuk pembeli pada kasus ini?')"
                                  class="space-y-2.5">
                                @csrf
                                @method('PATCH')
                                <x-ui.field label="Nominal Refund (Rp)" name="refund_amount">
                                    <input type="number" name="refund_amount" value="{{ $defaultRefund }}" min="1" max="{{ max(1, $defaultRefund) }}" class="foodora-input !min-h-[38px] !rounded-[6px] text-xs font-bold">
                                </x-ui.field>
                                <x-ui.field label="Catatan Penyelesaian" name="resolution_note">
                                    <input type="text" name="resolution_note" placeholder="Catatan untuk pembeli..." class="foodora-input !min-h-[38px] !rounded-[6px] text-xs">
                                </x-ui.field>
                                <x-admin.button type="submit" variant="primary" size="md" class="w-full">
                                    Refund Pembeli
                                </x-admin.button>
                            </form>

                            <form method="POST"
                                  action="{{ route('admin.complaints.reject', $selected) }}"
                                  onsubmit="return confirm('Tolak pengajuan komplain/retur ini?')">
                                @csrf
                                @method('PATCH')
                                <x-admin.button type="submit" variant="danger" size="md" class="w-full">
                                    Tolak Pengajuan
                                </x-admin.button>
                            </form>
                        </div>
                    @elseif ($selected->refunded_amount > 0)
                        <x-ui.alert type="success" :message="'Refund selesai: Rp' . number_format($selected->refunded_amount, 0, ',', '.')" />
                    @endif
                @else
                    <p class="text-xs text-[#57534E] text-center py-8">Pilih kasus di sebelah kiri untuk melihat detail.</p>
                @endif
            </x-admin.card>
        </div>
    </div>
</x-app-layout>
