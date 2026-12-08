<x-app-layout title="Metode Pembayaran Toko — Foodora Seller">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Metode Pembayaran Toko</h1>
                <p class="text-xs text-[#57534E] mt-0.5">Pilih metode pembayaran yang dapat digunakan pembeli di tokomu (Bank, E-Wallet, QRIS, COD) serta rekening pencairan saldo.</p>
            </div>
            <a href="{{ route('vendor.settings.edit') }}"
               class="inline-flex items-center px-3.5 py-2 rounded-[8px] border border-[#CBD5E1] bg-white text-xs font-bold text-[#0B1930] hover:bg-[#F8FAFC]">
                &larr; Kembali ke Pengaturan Toko
            </a>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        <form method="POST" action="{{ route('vendor.payment-settings.update') }}" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            @csrf
            @method('PUT')

            {{-- Kolom Kiri: Pilihan Metode Pembayaran Pembeli --}}
            <div class="lg:col-span-7 bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-4">
                <div class="pb-2.5 border-b border-[#E7E5E4]">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Metode Pembayaran yang Diterima Toko</h2>
                    <p class="text-[11px] text-[#57534E] mt-0.5">Centang opsi pembayaran yang tersedia untuk pelanggan saat checkout.</p>
                </div>

                <div class="space-y-3">
                    @foreach ($availableMethods as $method)
                        @php
                            $checked = in_array($method['code'], old('payment_methods', $selectedMethods), true);
                        @endphp
                        <label class="flex items-start justify-between gap-3 p-3.5 rounded-[10px] border transition cursor-pointer {{ $checked ? 'border-[#0B1930] bg-[#F8FAFC]' : 'border-[#E7E5E4] hover:bg-[#F8FAFC]' }}">
                            <div class="flex items-start gap-3">
                                <input type="checkbox"
                                       name="payment_methods[]"
                                       value="{{ $method['code'] }}"
                                       @checked($checked)
                                       class="mt-0.5 w-4 h-4 rounded text-[#0B1930] focus:ring-[#0B1930]">
                                <div>
                                    <div class="text-xs font-extrabold text-[#0B1930]">{{ $method['name'] }}</div>
                                    <div class="text-[11px] text-[#57534E] mt-0.5">{{ $method['desc'] }}</div>
                                </div>
                            </div>
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ $checked ? 'bg-[#DCFCE7] text-[#166534]' : 'bg-[#F1F5F9] text-[#64748B]' }}">
                                {{ $checked ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Kolom Kanan: Rekening Pencairan Dana Seller --}}
            <div class="lg:col-span-5 bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-4">
                <div class="pb-2.5 border-b border-[#E7E5E4]">
                    <h2 class="text-sm font-extrabold text-[#0B1930]">Rekening Pencairan Saldo</h2>
                    <p class="text-[11px] text-[#57534E] mt-0.5">Rekening tujuan saat kamu menarik saldo penjualan.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Nama Bank / E-Wallet</label>
                    <input type="text"
                           name="bank_name"
                           value="{{ old('bank_name', $shop->bank_name ?? '') }}"
                           placeholder="Contoh: BCA / BRI / Mandiri / DANA"
                           class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Nomor Rekening / Nomor E-Wallet</label>
                    <input type="text"
                           name="account_number"
                           value="{{ old('account_number', $shop->account_number ?? '') }}"
                           placeholder="Masukkan nomor rekening aktif"
                           class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Nama Pemilik Rekening (Atas Nama)</label>
                    <input type="text"
                           name="account_holder"
                           value="{{ old('account_holder', $shop->account_holder ?? auth()->user()->name) }}"
                           placeholder="Nama sesuai buku tabungan / akun"
                           class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                </div>

                <div class="pt-2">
                    <button type="submit" class="w-full px-5 py-2.5 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848] transition">
                        Simpan Pengaturan Pembayaran
                    </button>
                </div>
            </div>
        </form>
    </div>
</x-app-layout>