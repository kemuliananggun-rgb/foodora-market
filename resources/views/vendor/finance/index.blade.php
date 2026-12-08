<x-app-layout title="Saldo & Pencairan Dana — Foodora Seller">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Saldo &amp; Pencairan Dana</h1>
                <p class="text-xs text-[#57534E] mt-0.5">Dana penjualan otomatis masuk ke saldo toko setelah pesanan selesai dan dikurangi komisi marketplace.</p>
            </div>
            <a href="{{ route('vendor.settings.edit') }}"
               class="inline-flex items-center px-3.5 py-2 rounded-[8px] border border-[#CBD5E1] bg-white text-xs font-bold text-[#0B1930] hover:bg-[#F8FAFC]">
                Pengaturan Toko &rarr;
            </a>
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

        {{-- Kartu Ringkasan Keuangan --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-[#0B1930] text-white rounded-[12px] p-4">
                <p class="text-xs text-slate-300 font-semibold">Saldo Dapat Ditarik</p>
                <p class="text-2xl font-extrabold mt-1.5">Rp{{ number_format($withdrawableBalance, 0, ',', '.') }}</p>
                <p class="text-[11px] text-slate-300 mt-1">Total saldo: Rp{{ number_format($availableBalance, 0, ',', '.') }}</p>
            </div>

            <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4">
                <p class="text-xs text-[#57534E] font-semibold">Sedang Diproses Admin</p>
                <p class="text-xl font-extrabold text-amber-600 mt-1.5">Rp{{ number_format($pendingPayoutAmount, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Menunggu transfer pencairan</p>
            </div>

            <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4">
                <p class="text-xs text-[#57534E] font-semibold">Total Penjualan Selesai</p>
                <p class="text-xl font-extrabold text-[#0B1930] mt-1.5">Rp{{ number_format($totalGrossSales, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Omzet kotor pesanan selesai</p>
            </div>

            <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4">
                <p class="text-xs text-[#57534E] font-semibold">Total Komisi Platform</p>
                <p class="text-xl font-extrabold text-[#0B1930] mt-1.5">Rp{{ number_format($totalCommissionPaid, 0, ',', '.') }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Otomatis terpotong per transaksi</p>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            {{-- Form Tarik Dana (Rekening Terkunci) --}}
            <div class="lg:col-span-4 bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-4">
                <div class="flex items-center justify-between pb-2 border-b border-[#E7E5E4]">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Ajukan Pencairan Dana</h2>
                    <a href="{{ route('vendor.payment-settings.edit') }}" class="text-[11px] font-bold text-[#0B1930] underline hover:opacity-80">
                        {{ $hasBankAccount ? 'Ubah Rekening' : 'Atur Rekening' }}
                    </a>
                </div>

                @if (!$hasBankAccount)
                    <div class="p-3.5 rounded-[8px] bg-amber-50 border border-amber-200 text-xs text-amber-900 space-y-2">
                        <p class="font-bold">Rekening pencairan belum diatur.</p>
                        <p class="text-[11px]">Atur rekening bank atau e-wallet tokomu terlebih dahulu sebelum mengajukan penarikan dana.</p>
                        <a href="{{ route('vendor.payment-settings.edit') }}"
                           class="inline-flex items-center px-3 py-1.5 rounded-[6px] bg-[#0B1930] text-white text-[11px] font-bold">
                            Atur Rekening Sekarang &rarr;
                        </a>
                    </div>
                @else
                    <form method="POST" action="{{ route('vendor.finance.payout') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label class="block text-xs font-bold text-[#0B1930] mb-1">Nominal Penarikan (Rp)</label>
                            <input type="number"
                                   name="amount"
                                   min="10000"
                                   max="{{ $withdrawableBalance }}"
                                   value="{{ old('amount', $withdrawableBalance >= 10000 ? $withdrawableBalance : '') }}"
                                   required
                                   placeholder="Minimal Rp10.000"
                                   class="foodora-input !rounded-[8px] !min-h-[38px] text-xs font-bold">
                        </div>

                        {{-- Info Rekening Terkunci --}}
                        <div class="p-3 rounded-[8px] bg-[#F8FAFC] border border-[#E2E8F0] space-y-2.5">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-extrabold uppercase tracking-wide text-[#57534E]">Rekening Tujuan (Terkunci)</span>
                                <span class="px-2 py-0.5 rounded bg-[#EAF0F8] text-[#0B1930] text-[10px] font-bold">Terdaftar</span>
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-[#57534E] mb-0.5">Bank / E-Wallet</label>
                                <input type="text"
                                       value="{{ $shop->bank_name }}"
                                       readonly
                                       disabled
                                       class="foodora-input !rounded-[6px] !min-h-[34px] text-xs font-bold bg-[#EEF2F6] text-[#0B1930] cursor-not-allowed">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-[#57534E] mb-0.5">Nomor Rekening</label>
                                <input type="text"
                                       value="{{ $shop->account_number }}"
                                       readonly
                                       disabled
                                       class="foodora-input !rounded-[6px] !min-h-[34px] text-xs font-bold bg-[#EEF2F6] text-[#0B1930] cursor-not-allowed">
                            </div>

                            <div>
                                <label class="block text-[11px] font-semibold text-[#57534E] mb-0.5">Nama Pemilik Rekening</label>
                                <input type="text"
                                       value="{{ $shop->account_holder }}"
                                       readonly
                                       disabled
                                       class="foodora-input !rounded-[6px] !min-h-[34px] text-xs font-bold bg-[#EEF2F6] text-[#0B1930] cursor-not-allowed">
                            </div>
                        </div>

                        <button type="submit"
                                @disabled($withdrawableBalance < 10000)
                                class="w-full py-2.5 px-4 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848] disabled:opacity-50 transition">
                            Ajukan Pencairan Dana
                        </button>
                    </form>
                @endif
            </div>

            {{-- Riwayat Pencairan & Rincian Penghasilan --}}
            <div class="lg:col-span-8 space-y-5">
                <div class="bg-white border border-[#E7E5E4] rounded-[12px] overflow-hidden">
                    <div class="px-4 py-3 border-b border-[#E7E5E4]">
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Riwayat Pengajuan Pencairan Dana</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Tanggal</th>
                                    <th class="px-4 py-2.5">Rekening Tujuan</th>
                                    <th class="px-4 py-2.5">Nominal</th>
                                    <th class="px-4 py-2.5">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                @forelse ($payoutHistory as $payout)
                                    <tr>
                                        <td class="px-4 py-3 text-[#57534E]">{{ $payout->created_at?->format('d M Y H:i') }}</td>
                                        <td class="px-4 py-3">
                                            <div class="font-bold text-[#0B1930]">{{ $payout->bank_name }} — {{ $payout->account_number }}</div>
                                            <div class="text-[11px] text-[#57534E]">a.n. {{ $payout->account_name }}</div>
                                        </td>
                                        <td class="px-4 py-3 font-extrabold text-[#0B1930]">Rp{{ number_format($payout->amount, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3">
                                            @if ($payout->status === 'approved')
                                                <span class="px-2 py-0.5 rounded bg-emerald-50 text-emerald-700 font-bold">Disetujui</span>
                                            @elseif ($payout->status === 'rejected')
                                                <span class="px-2 py-0.5 rounded bg-red-50 text-red-700 font-bold" title="{{ $payout->admin_note }}">Ditolak</span>
                                            @else
                                                <span class="px-2 py-0.5 rounded bg-amber-50 text-amber-700 font-bold">Menunggu</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-[#57534E]">Belum ada riwayat penarikan dana.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if (method_exists($payoutHistory, 'hasPages') && $payoutHistory->hasPages())
                        <div class="p-4 border-t border-[#E7E5E4]">
                            {{ $payoutHistory->links() }}
                        </div>
                    @endif
                </div>

                <div class="bg-white border border-[#E7E5E4] rounded-[12px] overflow-hidden">
                    <div class="px-4 py-3 border-b border-[#E7E5E4]">
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Rincian Pendapatan Pesanan Selesai</h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                                <tr>
                                    <th class="px-4 py-2.5">Invoice</th>
                                    <th class="px-4 py-2.5">Penjualan</th>
                                    <th class="px-4 py-2.5">Potongan Komisi</th>
                                    <th class="px-4 py-2.5 text-right">Pendapatan Bersih</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                @forelse ($settledOrders as $so)
                                    @php
                                        $comm = (int) ($so->commission_amount ?? 0);
                                        $net = (int) ($so->seller_earnings ?? max(0, (int) $so->subtotal - $comm));
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-bold text-[#0B1930]">{{ $so->sub_invoice ?? $so->order?->invoice_number ?? '#' . $so->id }}</td>
                                        <td class="px-4 py-3">Rp{{ number_format($so->subtotal, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-red-600">- Rp{{ number_format($comm, 0, ',', '.') }}</td>
                                        <td class="px-4 py-3 text-right font-extrabold text-emerald-700">+ Rp{{ number_format($net, 0, ',', '.') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-8 text-center text-[#57534E]">Belum ada pesanan selesai.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($settledOrders->hasPages())
                        <div class="p-4 border-t border-[#E7E5E4]">
                            {{ $settledOrders->links() }}
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>