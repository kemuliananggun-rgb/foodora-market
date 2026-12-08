<x-app-layout title="Pengaturan Toko — Foodora Seller">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-xl font-extrabold text-[#0B1930]">Pengaturan Toko</h1>
                <p class="text-xs text-[#57534E] mt-0.5">Kelola profil toko, status operasional buka/tutup, serta layanan kurir yang tersedia untuk pembeli.</p>
            </div>
            <a href="{{ route('vendor.payment-settings.edit') }}"
               class="inline-flex items-center px-3.5 py-2 rounded-[8px] border border-[#CBD5E1] bg-white text-xs font-bold text-[#0B1930] hover:bg-[#F8FAFC]">
                Atur Rekening Pembayaran &rarr;
            </a>
        </div>

        @if (session('success'))
            <x-ui.alert type="success" :message="session('success')" />
        @endif

        @if ($errors->any())
            <x-ui.alert type="error" :message="$errors->first()" />
        @endif

        <form method="POST" action="{{ route('vendor.settings.update') }}" enctype="multipart/form-data" class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
            @csrf
            @method('PUT')

            {{-- Kolom Kiri: Profil & Logo --}}
            <div class="lg:col-span-7 bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-4">
                <h2 class="text-sm font-extrabold text-[#0B1930] pb-2.5 border-b border-[#E7E5E4]">Identitas & Profil Toko</h2>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Nama Toko</label>
                    <input type="text" name="name" value="{{ old('name', $shop->name) }}" required maxlength="120" class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Kota / Lokasi Pengiriman</label>
                    <input type="text" name="city" value="{{ old('city', $shop->city) }}" placeholder="Contoh: Medan" maxlength="100" class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Deskripsi Singkat Toko</label>
                    <textarea name="description" rows="3" maxlength="1000" placeholder="Ceritakan keunggulan produk/kuliner tokomu..." class="foodora-input !rounded-[8px] text-xs">{{ old('description', $shop->description) }}</textarea>
                </div>

                <div>
                    <label class="block text-xs font-bold text-[#0B1930] mb-1">Logo Toko (Opsional, JPG/PNG/WEBP)</label>
                    <input type="file" name="logo" accept="image/*" class="text-xs text-[#57534E] file:mr-3 file:py-2 file:px-3.5 file:rounded-[8px] file:border-0 file:bg-[#EAF0F8] file:text-[#0B1930] file:font-bold">
                </div>
            </div>

            {{-- Kolom Kanan: Operasional & Jasa Kirim --}}
            <div class="lg:col-span-5 space-y-4">
                <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-4">
                    <h2 class="text-sm font-extrabold text-[#0B1930] pb-2.5 border-b border-[#E7E5E4]">Status Operasional</h2>

                    <label class="flex items-center justify-between gap-3 p-3 rounded-[8px] bg-[#F8FAFC] border border-[#E2E8F0] cursor-pointer">
                        <div>
                            <div class="text-xs font-extrabold text-[#0B1930]">Status Toko Buka</div>
                            <div class="text-[11px] text-[#57534E]">Nonaktifkan sementara jika toko sedang libur.</div>
                        </div>
                        <input type="checkbox" name="is_open" value="1" @checked(old('is_open', $shop->is_open ?? true)) class="w-4 h-4 rounded text-[#0B1930] focus:ring-[#0B1930]">
                    </label>

                    <div>
                        <label class="block text-xs font-bold text-[#0B1930] mb-1">Jam Operasional</label>
                        <input type="text" name="opening_hours" value="{{ old('opening_hours', $shop->opening_hours ?? '08:00 - 21:00 WIB') }}" placeholder="Contoh: Senin - Minggu, 08:00 - 21:00" class="foodora-input !rounded-[8px] !min-h-[40px] text-xs">
                    </div>
                </div>

                <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-5 space-y-3">
                    <h2 class="text-sm font-extrabold text-[#0B1930] pb-2 border-b border-[#E7E5E4]">Jasa Pengiriman Aktif</h2>

                    <div class="space-y-2">
                        @foreach ($availableCouriers as $courier)
                            @php
                                $code = $courier->code ?? strtolower($courier->name);
                            @endphp
                            <label class="flex items-center gap-2.5 text-xs font-semibold text-[#1F2937] p-2 rounded-[6px] hover:bg-[#F8FAFC] cursor-pointer">
                                <input type="checkbox"
                                       name="shipping_services[]"
                                       value="{{ $code }}"
                                       @checked(in_array($code, old('shipping_services', $selectedServices), true))
                                       class="w-4 h-4 rounded text-[#0B1930]">
                                <span>{{ $courier->name }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <button type="submit" class="w-full py-2.5 px-4 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848] transition">
                    Simpan Pengaturan Toko
                </button>
            </div>
        </form>
    </div>
</x-app-layout>