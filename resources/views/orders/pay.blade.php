@php
    $expiresAt = $order->payment_expires_at ?? $order->created_at->copy()->addHours(24);
    $expiresIso = $expiresAt->toIso8601String();
    $isPaid = $order->payment_status === 'paid';
    $isFailedOrExpired = in_array($order->payment_status, ['failed', 'expire', 'expired', 'cancel', 'cancelled', 'deny'], true);

    $channelLabels = [
        'bca' => 'Virtual Account BCA',
        'bri' => 'Virtual Account BRI',
        'bni' => 'Virtual Account BNI',
        'gopay' => 'GoPay',
        'dana' => 'DANA',
        'ovo' => 'OVO',
        'qris' => 'QRIS',
        'credit_card' => 'Kartu kredit/debit',
    ];

    $instructions = match ($order->payment_channel) {
        'bca', 'bri', 'bni' => [
            'Salin nomor Virtual Account atau tekan tombol Lanjutkan Pembayaran Midtrans untuk melihat nomor VA aktif.',
            'Buka aplikasi mobile banking atau ATM bank terkait dan pilih menu Transfer Virtual Account.',
            'Masukkan nomor Virtual Account dan pastikan nominal tagihan sesuai.',
            'Konfirmasi transaksi dengan PIN Anda, lalu tekan Cek status pembayaran di halaman ini.',
        ],
        'gopay', 'dana', 'ovo' => [
            'Tekan tombol Bayar Sekarang via Midtrans untuk membuka instruksi atau QR e-wallet.',
            'Konfirmasi pembayaran di aplikasi dompet digital Anda sebelum batas waktu berakhir.',
            'Setelah pembayaran berhasil, tekan Cek status pembayaran untuk memperbarui pesanan.',
        ],
        'qris' => [
            'Tekan tombol Bayar Sekarang via Midtrans untuk menampilkan kode QRIS.',
            'Pindai kode QRIS menggunakan aplikasi e-wallet atau mobile banking apa saja.',
            'Periksa nominal tagihan dan selesaikan pembayaran.',
        ],
        default => [
            'Tekan tombol Bayar Sekarang via Midtrans untuk membuka jendela pembayaran resmi.',
            'Lengkapi detail pembayaran dan selesaikan verifikasi keamanan.',
            'Status pesanan akan diperbarui otomatis setelah notifikasi resmi Midtrans diterima.',
        ],
    };
@endphp

<x-app-layout title="Pembayaran Pesanan — Foodora Market">
    <div class="max-w-[1200px] mx-auto px-4 sm:px-6 py-6 space-y-6"
         x-data="{
             expiresAt: @js($expiresIso),
             hours: '00',
             minutes: '00',
             seconds: '00',
             copied: false,
             showMethodForm: false,
             selectedChannel: @js($order->payment_channel ?? 'bca'),
             checking: false,
             statusMessage: '',
             init() {
                 this.tick();
                 setInterval(() => this.tick(), 1000);
             },
             tick() {
                 if (!this.expiresAt) return;
                 const diff = Math.max(0, Math.floor((new Date(this.expiresAt).getTime() - Date.now()) / 1000));
                 this.hours = String(Math.floor(diff / 3600)).padStart(2, '0');
                 this.minutes = String(Math.floor((diff % 3600) / 60)).padStart(2, '0');
                 this.seconds = String(diff % 60).padStart(2, '0');
             },
             copyValue(text) {
                 if (!text) return;
                 navigator.clipboard.writeText(text).then(() => {
                     this.copied = true;
                     setTimeout(() => this.copied = false, 2000);
                 });
             }
         }">

        {{-- Header --}}
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-[#0B1930]">Pembayaran Pesanan</h1>
                <p class="text-sm text-[#57534E] mt-1">
                    Invoice <strong class="text-[#0B1930]">#{{ $order->invoice_number }}</strong>
                </p>
            </div>
            <x-ui.button :href="route('orders.index')" variant="secondary" size="sm">
                Kembali ke Pesanan Saya
            </x-ui.button>
        </div>

        @if (session('status'))
            <x-ui.alert type="success" :message="session('status')" />
        @endif

        @if (session('error'))
            <x-ui.alert type="error" :message="session('error')" />
        @endif

        {{-- Tata Letak 2 Kolom (2/3 Konten, 1/3 Ringkasan) di atas 800px --}}
        <div class="grid grid-cols-1 min-[800px]:grid-cols-12 gap-6 items-start">

            {{-- Kolom Kiri (2/3): Batas Bayar, VA, Langkah Pembayaran, Rincian --}}
            <div class="min-[800px]:col-span-8 space-y-5">

                {{-- Hitung Mundur Batas Bayar --}}
                @if (!$isPaid && !$isFailedOrExpired)
                    <div class="bg-[#0B1930] text-white rounded-[12px] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#E3EAF3]">
                                Batas Waktu Pembayaran
                            </p>
                            <p class="text-sm text-white/85 mt-1">
                                Selesaikan pembayaran sebelum {{ $expiresAt->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB agar stok tidak dilepas.
                            </p>
                        </div>

                        <div class="flex items-center gap-1.5 font-extrabold text-base tabular-nums shrink-0">
                            <span class="px-3 py-2 rounded-[10px] bg-white/15" x-text="hours">00</span>
                            <span>:</span>
                            <span class="px-3 py-2 rounded-[10px] bg-white/15" x-text="minutes">00</span>
                            <span>:</span>
                            <span class="px-3 py-2 rounded-[10px] bg-white/15" x-text="seconds">00</span>
                        </div>
                    </div>
                @endif

                {{-- Nomor Virtual Account / Referensi Pembayaran + Tombol Salin --}}
                <x-ui.card class="space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b border-[#E7E5E4]">
                        <div>
                            <p class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Metode Pembayaran</p>
                            <h2 class="text-base font-extrabold text-[#0B1930] mt-0.5">
                                {{ $order->payment_method_label }}
                            </h2>
                        </div>
                        <x-ui.status-tag tone="neutral">Midtrans</x-ui.status-tag>
                    </div>

                    @php
                        $copyTarget = $order->payment_va_number ?: $order->invoice_number;
                    @endphp

                    <div class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold text-[#57534E]">
                                {{ $order->payment_va_number ? 'Nomor Virtual Account / Kode Bayar' : 'Nomor Invoice / Referensi Pembayaran' }}
                            </p>
                            <p class="text-lg font-extrabold tracking-wider text-[#0B1930] mt-1 select-all">
                                {{ $copyTarget }}
                            </p>
                            @if (!$order->payment_va_number && !$isPaid && !$isFailedOrExpired)
                                <p class="text-xs text-[#57534E] mt-1">
                                    Klik tombol Bayar Sekarang via Midtrans di sebelah kanan untuk menghasilkan nomor VA / QR aktif.
                                </p>
                            @endif
                        </div>

                        <button type="button"
                                @click="copyValue(@js($copyTarget))"
                                class="inline-flex items-center justify-center gap-2 min-h-[40px] px-4 rounded-[10px] bg-white border-[1.5px] border-[#0B1930] text-[#0B1930] text-xs font-bold hover:bg-[#EAF0F8] transition shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <rect x="9" y="9" width="13" height="13" rx="2"/>
                                <path d="M5 15H4a2 2 0 01-2-2V4a2 2 0 012-2h9a2 2 0 012 2v1"/>
                            </svg>
                            <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                        </button>
                    </div>

                    {{-- Langkah Cara Membayar --}}
                    <div class="space-y-3 pt-2">
                        <h3 class="text-sm font-extrabold text-[#0B1930]">Langkah Cara Membayar</h3>
                        <ol class="space-y-2.5">
                            @foreach ($instructions as $idx => $step)
                                <li class="flex items-start gap-3 text-sm text-[#1F2937]">
                                    <span class="w-6 h-6 rounded-full bg-[#E3EAF3] text-[#0B1930] text-xs font-extrabold flex items-center justify-center shrink-0 mt-0.5">
                                        {{ $idx + 1 }}
                                    </span>
                                    <span class="leading-relaxed">{{ $step }}</span>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </x-ui.card>

                {{-- Rincian Pesanan --}}
                <x-ui.card class="space-y-4">
                    <h2 class="text-base font-extrabold text-[#0B1930]">Rincian Pesanan</h2>
                    <div class="space-y-3">
                        @foreach ($order->shopOrders as $shopOrder)
                            <div class="p-4 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-2.5">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b border-[#E7E5E4]">
                                    <span class="text-sm font-bold text-[#0B1930]">{{ $shopOrder->shop?->name ?? 'Toko' }}</span>
                                    <span class="text-xs text-[#57534E]">Ongkir Rp{{ number_format($shopOrder->shipping_cost, 0, ',', '.') }}</span>
                                </div>
                                @foreach ($shopOrder->items as $item)
                                    <div class="flex justify-between gap-3 text-xs text-[#1F2937]">
                                        <span>
                                            {{ $item->product_name }}
                                            @if ($item->variant_label)
                                                ({{ $item->variant_label }})
                                            @endif
                                            x{{ $item->quantity }}
                                        </span>
                                        <span class="font-bold">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            </div>

            {{-- Kolom Kanan (1/3): Kartu Status & Aksi Pembayaran --}}
            <div class="min-[800px]:col-span-4 space-y-4 min-[800px]:sticky min-[800px]:top-24">

                {{-- Kartu Status --}}
                <x-ui.card class="space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold uppercase tracking-wider text-[#57534E]">Status Pembayaran</span>
                        @if ($isPaid)
                            <x-ui.status-tag tone="success">Lunas</x-ui.status-tag>
                        @elseif ($isFailedOrExpired)
                            <x-ui.status-tag tone="danger">{{ $order->payment_status_label }}</x-ui.status-tag>
                        @else
                            <x-ui.status-tag tone="neutral">Menunggu pembayaran</x-ui.status-tag>
                        @endif
                    </div>

                    @if ($isPaid)
                        <x-ui.alert type="success" message="Pembayaran telah terverifikasi resmi oleh Midtrans. Pesanan Anda sedang diproses penjual." />
                    @elseif ($isFailedOrExpired)
                        <x-ui.alert type="error" message="Pembayaran kedaluwarsa atau dibatalkan. Stok produk telah dikembalikan secara otomatis." />
                    @else
                        <p class="text-xs text-[#57534E] leading-relaxed">
                            Status pembayaran hanya berubah setelah notifikasi resmi Midtrans terverifikasi oleh server.
                        </p>
                    @endif

                    {{-- Ringkasan Tagihan --}}
                    <div class="space-y-2 pt-3 border-t border-[#E7E5E4] text-sm">
                        <div class="flex justify-between text-[#57534E]">
                            <span>Subtotal</span>
                            <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->total_price, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between text-[#57534E]">
                            <span>Ongkir</span>
                            <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->shipping_cost, 0, ',', '.') }}</span>
                        </div>
                        @if (($order->service_fee ?? 0) > 0)
                            <div class="flex justify-between text-[#57534E]">
                                <span>Biaya layanan</span>
                                <span class="font-semibold text-[#1F2937]">Rp{{ number_format($order->service_fee, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        @if (($order->discount_amount ?? 0) > 0)
                            <div class="flex justify-between text-[#166534]">
                                <span>Diskon voucher</span>
                                <span class="font-bold">-Rp{{ number_format($order->discount_amount, 0, ',', '.') }}</span>
                            </div>
                        @endif
                        <div class="flex justify-between items-center pt-3 border-t border-[#E7E5E4]">
                            <span class="font-bold text-[#1F2937]">Total Tagihan</span>
                            <span class="text-xl font-extrabold text-[#0B1930]">
                                Rp{{ number_format($order->grand_total, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Aksi Pembayaran --}}
                    <div class="space-y-2.5 pt-2">
                        @if ($isPaid)
                            <x-ui.button :href="route('orders.show', $order)" variant="primary" size="lg" class="w-full">
                                Lihat Detail Pesanan
                            </x-ui.button>
                        @elseif (!$isFailedOrExpired)
                            @if ($order->snap_token)
                                <x-ui.button type="button" id="pay-button" variant="primary" size="lg" class="w-full">
                                    Bayar Sekarang via Midtrans
                                </x-ui.button>
                            @endif

                            <x-ui.button type="button" id="check-status-button" variant="secondary" size="md" class="w-full">
                                Cek status pembayaran
                            </x-ui.button>

                            <p id="status-feedback" class="text-xs text-center text-[#57534E] hidden"></p>

                            <button type="button"
                                    @click="showMethodForm = !showMethodForm"
                                    class="w-full min-h-[40px] px-4 rounded-[10px] border border-[#E7E5E4] text-xs font-bold text-[#34547C] hover:bg-[#F5F7FA] transition">
                                Ganti metode pembayaran
                            </button>

                            {{-- Form Ganti Metode Pembayaran --}}
                            <form x-show="showMethodForm"
                                  x-cloak
                                  method="POST"
                                  action="{{ route('orders.change-payment-method', $order) }}"
                                  class="p-3.5 rounded-[12px] bg-[#F5F7FA] border border-[#E7E5E4] space-y-3">
                                @csrf
                                @method('PATCH')
                                <label class="block text-xs font-bold text-[#1F2937]">Pilih Metode Baru</label>
                                <select name="payment_channel" x-model="selectedChannel" class="foodora-input !min-h-[38px] text-xs">
                                    @foreach ($availableChannels as $ch)
                                        <option value="{{ $ch }}">{{ $channelLabels[$ch] ?? strtoupper($ch) }}</option>
                                    @endforeach
                                </select>
                                <x-ui.button type="submit" variant="primary" size="sm" class="w-full">
                                    Simpan Metode Baru
                                </x-ui.button>
                            </form>
                        @else
                            <x-ui.button :href="route('home')" variant="primary" size="lg" class="w-full">
                                Belanja Lagi
                            </x-ui.button>
                        @endif
                    </div>
                </x-ui.card>
            </div>
        </div>
    </div>

    @if (!$isPaid && !$isFailedOrExpired)
        @if ($order->snap_token)
            <script src="{{ config('services.midtrans.snap_url') }}" data-client-key="{{ config('services.midtrans.client_key') }}"></script>
        @endif

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const payButton = document.getElementById('pay-button');
                const checkStatusButton = document.getElementById('check-status-button');
                const feedbackEl = document.getElementById('status-feedback');
                const snapToken = @json($order->snap_token);
                const statusUrl = @json(route('orders.payment-status', $order));
                const syncStatusUrl = @json(route('orders.sync-payment-status', $order));

                function showFeedback(text) {
                    if (!feedbackEl) return;
                    feedbackEl.textContent = text;
                    feedbackEl.classList.remove('hidden');
                }

                async function queryServerStatus(manual = false) {
                    if (manual && checkStatusButton) {
                        checkStatusButton.disabled = true;
                        checkStatusButton.textContent = 'Memeriksa ke server...';
                    }

                    try {
                        let response = await fetch(syncStatusUrl, {
                            headers: { 'Accept': 'application/json' }
                        });

                        if (!response.ok) {
                            response = await fetch(statusUrl, {
                                headers: { 'Accept': 'application/json' }
                            });
                        }

                        if (!response.ok) {
                            if (manual) showFeedback('Belum dapat memeriksa status pembayaran. Coba beberapa saat lagi.');
                            return;
                        }

                        const data = await response.json();

                        if (data.payment_status === 'paid') {
                            window.location.href = data.redirect_url;
                            return;
                        }

                        if (['failed', 'deny', 'cancel', 'expire', 'expired', 'cancelled'].includes(data.payment_status)) {
                            window.location.reload();
                            return;
                        }

                        if (manual) {
                            showFeedback('Status saat ini: Menunggu pembayaran terverifikasi Midtrans.');
                        }
                    } catch (e) {
                        if (manual) showFeedback('Gagal menghubungi server. Periksa koneksi Anda.');
                    } finally {
                        if (manual && checkStatusButton) {
                            checkStatusButton.disabled = false;
                            checkStatusButton.textContent = 'Cek status pembayaran';
                        }
                    }
                }

                if (checkStatusButton) {
                    checkStatusButton.addEventListener('click', () => queryServerStatus(true));
                }

                setInterval(() => queryServerStatus(false), 5000);

                if (payButton && snapToken && window.snap) {
                    payButton.addEventListener('click', function () {
                        payButton.disabled = true;
                        payButton.textContent = 'Membuka Midtrans...';

                        window.snap.pay(snapToken, {
                            onSuccess: function () {
                                queryServerStatus(true);
                            },
                            onPending: function () {
                                payButton.disabled = false;
                                payButton.textContent = 'Bayar Sekarang via Midtrans';
                                queryServerStatus(true);
                            },
                            onError: function () {
                                payButton.disabled = false;
                                payButton.textContent = 'Bayar Sekarang via Midtrans';
                                queryServerStatus(true);
                            },
                            onClose: function () {
                                payButton.disabled = false;
                                payButton.textContent = 'Bayar Sekarang via Midtrans';
                                queryServerStatus(false);
                            }
                        });
                    });
                }
            });
        </script>
    @endif
</x-app-layout>
