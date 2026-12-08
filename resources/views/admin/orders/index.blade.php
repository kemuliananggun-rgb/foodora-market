<x-app-layout title="Pesanan & Pembayaran — Admin Foodora Market">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Pesanan & Pembayaran</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Kelola seluruh transaksi, komisi platform, pengaturan Midtrans, dan log webhook.</p>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        {{-- Tabs: Transaksi & Payment Gateway --}}
        <div class="flex gap-2 border-b border-[#E7E5E4]">
            <a href="{{ route('admin.orders.index', ['tab' => 'transactions']) }}"
               class="px-4 py-2.5 rounded-t-[6px] text-xs font-bold transition {{ $tab !== 'gateway' ? 'bg-[#EAF0F8] border-b-2 border-[#0B1930] text-[#0B1930]' : 'text-[#57534E] hover:text-[#0B1930]' }}">
                Transaksi
            </a>
            <a href="{{ route('admin.orders.index', ['tab' => 'gateway']) }}"
               class="px-4 py-2.5 rounded-t-[6px] text-xs font-bold transition {{ $tab === 'gateway' ? 'bg-[#EAF0F8] border-b-2 border-[#0B1930] text-[#0B1930]' : 'text-[#57534E] hover:text-[#0B1930]' }}">
                Payment gateway
            </a>
        </div>

        @if ($tab !== 'gateway')
            {{-- Ringkasan Transaksi --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Total transaksi lunas</p>
                    <p class="text-xl font-extrabold text-[#0B1930] mt-1.5">Rp{{ number_format($totalTransactionsValue, 0, ',', '.') }}</p>
                </x-admin.card>
                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Komisi platform terkumpul</p>
                    <p class="text-xl font-extrabold text-[#166534] mt-1.5">Rp{{ number_format($platformCommissionTotal, 0, ',', '.') }}</p>
                </x-admin.card>
                <x-admin.card>
                    <p class="text-xs font-semibold text-[#57534E]">Menunggu pembayaran</p>
                    <p class="text-xl font-extrabold text-[#0B1930] mt-1.5">{{ number_format($waitingPaymentCount, 0, ',', '.') }} pesanan</p>
                </x-admin.card>
            </div>

            {{-- Tabel Transaksi --}}
            <x-admin.card :padded="false" class="overflow-hidden">
                <form method="GET" action="{{ route('admin.orders.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2.5">
                    <input type="hidden" name="tab" value="transactions">
                    <input type="search"
                           name="search"
                           value="{{ request('search') }}"
                           placeholder="Cari nomor invoice atau pelanggan..."
                           class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[180px] text-xs">

                    <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-44 text-xs">
                        <option value="">Semua Status</option>
                        <option value="paid" @selected(request('status') === 'paid')>Lunas</option>
                        <option value="unpaid" @selected(request('status') === 'unpaid')>Belum Bayar</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                        <option value="expired" @selected(request('status') === 'expired')>Kedaluwarsa</option>
                        <option value="cancelled" @selected(request('status') === 'cancelled')>Dibatalkan</option>
                        <option value="refunded" @selected(request('status') === 'refunded')>Refund</option>
                    </select>

                    <x-admin.button type="submit" variant="primary" size="sm">Terapkan</x-admin.button>
                    <x-admin.button :href="route('admin.orders.index', ['tab' => 'transactions'])" variant="outline" size="sm">Reset</x-admin.button>
                </form>

                <div class="w-full overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-xs sm:text-sm">
                        <thead class="bg-[#EAF0F8] text-[#0B1930] text-xs font-bold uppercase">
                            <tr>
                                <th class="px-4 py-3">Invoice</th>
                                <th class="px-4 py-3">Pelanggan</th>
                                <th class="px-4 py-3">Metode</th>
                                <th class="px-4 py-3">Total</th>
                                <th class="px-4 py-3">Komisi</th>
                                <th class="px-4 py-3">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E7E5E4]">
                            @forelse ($rows as $order)
                                @php
                                    $orderCommission = (int) $order->shopOrders->sum('commission_amount');
                                @endphp
                                <tr class="hover:bg-[#F5F7FA]">
                                    <td class="px-4 py-3">
                                        <div class="font-bold text-[#0B1930]">{{ $order->invoice_number }}</div>
                                        <div class="text-[11px] text-[#57534E]">{{ $order->created_at?->format('d M Y, H:i') }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-[#1F2937]">{{ $order->user?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 uppercase text-xs font-bold text-[#34547C]">
                                        {{ $order->payment_channel ?? $order->payment_method }}
                                    </td>
                                    <td class="px-4 py-3 font-bold text-[#0B1930]">Rp{{ number_format($order->grand_total, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3 text-xs font-semibold text-[#57534E]">Rp{{ number_format($orderCommission, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">
                                        <x-ui.status-tag :tone="$order->payment_status === 'paid' ? 'success' : (in_array($order->payment_status, ['expired', 'cancelled', 'failed', 'deny'], true) ? 'danger' : 'neutral')">
                                            {{ $order->payment_status_label }}
                                        </x-ui.status-tag>
                                    </td>
                                    <td class="px-4 py-3 text-right">
                                        <x-admin.button :href="route('admin.orders.show', $order)" variant="secondary" size="sm">
                                            Detail
                                        </x-admin.button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-10 text-center text-xs text-[#57534E]">Belum ada transaksi.</td>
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
        @else
            {{-- Tab Payment Gateway --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">
                <x-admin.card class="lg:col-span-5 space-y-4">
                    <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Konfigurasi Midtrans & Webhook</h2>

                    <div class="space-y-2.5 text-xs">
                        <div class="p-3 rounded-[6px] bg-[#F5F7FA] border border-[#E7E5E4]">
                            <p class="text-[#57534E] font-semibold">Server Key (Disamarkan)</p>
                            <p class="font-mono font-bold text-[#0B1930] mt-1 break-all">{{ $maskedServerKey }}</p>
                        </div>

                        <div class="p-3 rounded-[6px] bg-[#F5F7FA] border border-[#E7E5E4]">
                            <p class="text-[#57534E] font-semibold">Endpoint Webhook Midtrans</p>
                            <p class="font-mono text-[#0B1930] mt-1 break-all">{{ route('webhooks.midtrans') }}</p>
                            <p class="text-[11px] text-[#166534] font-semibold mt-1">Verifikasi Signature SHA-512 & Idempotensi Aktif</p>
                        </div>

                        <div class="p-3 rounded-[6px] bg-[#F5F7FA] border border-[#E7E5E4] flex justify-between items-center">
                            <span class="text-[#57534E] font-semibold">Mode Lingkungan</span>
                            <x-ui.status-tag tone="neutral">
                                {{ config('services.midtrans.is_production') ? 'Production' : 'Sandbox' }}
                            </x-ui.status-tag>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.payments.gateway.update') }}" class="space-y-3 pt-2 border-t border-[#E7E5E4]">
                        @csrf
                        @method('PUT')
                        <p class="text-xs font-bold text-[#0B1930]">Metode Pembayaran Aktif</p>
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            @foreach ([
                                'bca' => 'VA BCA',
                                'bri' => 'VA BRI',
                                'bni' => 'VA BNI',
                                'gopay' => 'GoPay',
                                'dana' => 'DANA',
                                'ovo' => 'OVO',
                                'qris' => 'QRIS',
                                'credit_card' => 'Kartu Kredit/Debit',
                                'cod' => 'COD',
                            ] as $code => $label)
                                <label class="flex items-center gap-2 p-2 rounded-[6px] border border-[#E7E5E4] bg-white cursor-pointer">
                                    <input type="checkbox"
                                           name="enabled_methods[]"
                                           value="{{ $code }}"
                                           @checked(in_array($code, $enabledPaymentMethods, true))
                                           class="rounded border-[#A8A29E] text-[#0B1930]">
                                    <span class="font-semibold text-[#1F2937]">{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                        <x-admin.button type="submit" variant="primary" size="md" class="w-full">
                            Simpan Metode Aktif
                        </x-admin.button>
                    </form>
                </x-admin.card>

                <x-admin.card :padded="false" class="lg:col-span-7 overflow-hidden">
                    <div class="p-4 border-b border-[#E7E5E4]">
                        <h2 class="text-sm font-extrabold text-[#0B1930]">Log Notifikasi Webhook Terakhir</h2>
                        <p class="text-xs text-[#57534E]">Catatan notifikasi Midtrans beserta status signature & idempotensi</p>
                    </div>

                    <form method="GET" action="{{ route('admin.orders.index') }}" class="p-4 border-b border-[#E7E5E4] flex flex-wrap gap-2">
                        <input type="hidden" name="tab" value="gateway">
                        <input type="search" name="search" value="{{ request('search') }}" placeholder="Cari invoice..." class="foodora-input !min-h-[38px] !rounded-[6px] flex-1 min-w-[160px] text-xs">
                        <select name="status" class="foodora-input !min-h-[38px] !rounded-[6px] sm:w-40 text-xs">
                            <option value="">Semua Status</option>
                            <option value="settlement" @selected(request('status') === 'settlement')>Settlement</option>
                            <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                            <option value="expire" @selected(request('status') === 'expire')>Expire</option>
                            <option value="cancel" @selected(request('status') === 'cancel')>Cancel</option>
                        </select>
                        <x-admin.button type="submit" variant="primary" size="sm">Filter</x-admin.button>
                    </form>

                    <div class="w-full overflow-x-auto">
                        <table class="w-full min-w-[580px] text-left text-xs">
                            <thead class="bg-[#EAF0F8] text-[#0B1930] font-bold uppercase">
                                <tr>
                                    <th class="px-4 py-3">Invoice</th>
                                    <th class="px-4 py-3">Status Transaksi</th>
                                    <th class="px-4 py-3">Signature</th>
                                    <th class="px-4 py-3">Waktu</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#E7E5E4]">
                                @forelse ($webhookLogs as $log)
                                    <tr class="hover:bg-[#F5F7FA]">
                                        <td class="px-4 py-3 font-bold text-[#0B1930]">{{ $log->invoice_number }}</td>
                                        <td class="px-4 py-3 uppercase font-semibold">{{ $log->transaction_status }}</td>
                                        <td class="px-4 py-3">
                                            <x-ui.status-tag :tone="$log->signature_valid ? 'success' : 'danger'">
                                                {{ $log->signature_valid ? 'Valid' : 'Tidak Valid' }}
                                            </x-ui.status-tag>
                                        </td>
                                        <td class="px-4 py-3 text-[#57534E]">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-4 py-10 text-center text-[#57534E]">Belum ada log notifikasi webhook.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if (method_exists($webhookLogs, 'hasPages') && $webhookLogs->hasPages())
                        <div class="p-4 border-t border-[#E7E5E4]">
                            {{ $webhookLogs->links() }}
                        </div>
                    @endif
                </x-admin.card>
            </div>
        @endif
    </div>
</x-app-layout>
