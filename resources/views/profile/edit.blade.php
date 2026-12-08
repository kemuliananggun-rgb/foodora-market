<x-app-layout>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        .foodora-profile {
            --profile-navy: #0B1930;
            --profile-blue: #34547C;
            --profile-light: #EAF0F8;
            --profile-border: #E7E5E4;
            background: #F5F7FA;
            min-height: 100vh;
        }

        .foodora-profile .profile-header {
            background: #0B1930;
        }

        .foodora-profile .profile-avatar {
            background: #34547C;
            border: 1px solid rgba(255, 255, 255, 0.25);
        }

        .foodora-profile .profile-card {
            background: #FFFFFF;
            border: 1px solid #E7E5E4;
            border-radius: 12px;
        }

        .foodora-profile .profile-input {
            display: block;
            width: 100%;
            min-height: 42px;
            padding: 8px 12px;
            border: 1px solid #A8A29E;
            border-radius: 10px;
            background-color: #FFFFFF;
            color: #1F2937;
            font-size: 14px;
            line-height: 1.5;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .foodora-profile .profile-input:focus {
            outline: none;
            border-color: #0B1930;
            box-shadow: 0 0 0 3px rgba(52, 84, 124, 0.14);
        }

        .foodora-profile .profile-input:disabled {
            background-color: #F5F7FA;
            border-color: #E7E5E4;
            color: #57534E;
            cursor: not-allowed;
        }

        .foodora-profile .profile-input::placeholder {
            color: #57534E;
        }

        .foodora-profile select.profile-input {
            padding-right: 30px;
        }

        .foodora-profile .profile-label {
            display: block;
            color: #1F2937;
            font-size: 12px;
            font-weight: 600;
            margin-bottom: 6px;
        }

        .foodora-profile .profile-button {
            background-color: #0B1930;
            color: #FFFFFF;
            border: 1px solid #0B1930;
            border-radius: 10px;
            min-height: 42px;
            padding: 10px 18px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .foodora-profile .profile-button:hover {
            background-color: #34547C;
            border-color: #34547C;
        }

        .foodora-profile .profile-button-outline {
            background-color: #FFFFFF;
            color: #0B1930;
            border: 1.5px solid #0B1930;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .foodora-profile .profile-button-outline:hover {
            background-color: #EAF0F8;
        }

        .foodora-profile .profile-checkbox {
            accent-color: #0b1930;
            width: 16px;
            height: 16px;
            border: 1px solid #b8c6d8;
            border-radius: 4px;
            color: #0b1930;
        }

        .foodora-profile .profile-icon {
            width: 38px;
            height: 38px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #edf2fa;
            color: #0b1930;
            border-radius: 11px;
            flex-shrink: 0;
        }

        .foodora-profile .profile-icon svg {
            width: 19px;
            height: 19px;
        }

        .foodora-profile #profile-map {
            width: 100%;
            height: 288px;
            border-radius: 16px;
            border: 1px solid #d5deeb;
            overflow: hidden;
            z-index: 10;
        }

        @media (max-width: 640px) {
            .foodora-profile .profile-card {
                border-radius: 18px;
                padding: 18px;
            }

            .foodora-profile .profile-button {
                padding: 11px 15px;
            }
        }
    </style>

    <div class="foodora-profile py-6">
        <div class="max-w-[1200px] mx-auto px-4 sm:px-6 space-y-6">

            <!-- HEADER PROFIL -->
            <div class="profile-header relative overflow-hidden rounded-[12px] text-white p-5 md:p-6">

                <div class="absolute -right-12 -top-20 w-72 h-72 rounded-full border border-white/10 pointer-events-none"></div>

                <div class="absolute -right-20 -bottom-32 w-96 h-96 rounded-full bg-white/5 pointer-events-none"></div>

                <div class="relative z-10 flex flex-col sm:flex-row sm:items-center justify-between gap-6">

                    <div class="flex items-center gap-4">

                        <div class="profile-avatar w-16 h-16 rounded-2xl flex items-center justify-center text-2xl font-extrabold text-white shadow-lg shrink-0">
                            {{ strtoupper(substr(Auth::user()->name, 0, 1)) }}
                        </div>

                        <div class="min-w-0">

                            <p class="text-[10px] uppercase tracking-widest text-blue-200 font-bold mb-1">
                                Foodora Account
                            </p>

                            <div class="flex flex-wrap items-center gap-2">

                                <h1 class="text-xl md:text-2xl font-extrabold text-white">
                                    {{ Auth::user()->name }}
                                </h1>

                                <span class="px-2.5 py-1 text-[10px] font-bold rounded-full bg-white/10 text-blue-100 border border-white/20 uppercase">
                                    {{ Auth::user()->getRoleNames()->first() }}
                                </span>

                            </div>

                            <p class="text-sm text-slate-300 mt-1 break-all">
                                {{ Auth::user()->email }}
                            </p>

                        </div>

                    </div>

                    <a href="{{ route('dashboard') }}"
                       class="inline-flex items-center justify-center gap-2 px-4 py-3 bg-white/10 hover:bg-white/20 border border-white/20 rounded-xl text-xs font-bold text-white transition self-start sm:self-center">

                        <svg xmlns="http://www.w3.org/2000/svg"
                             width="16"
                             height="16"
                             fill="none"
                             viewBox="0 0 24 24"
                             stroke="currentColor"
                             stroke-width="2">

                            <path stroke-linecap="round"
                                  stroke-linejoin="round"
                                  d="M19 12H5m7 7-7-7 7-7"/>

                        </svg>

                        Kembali ke Dashboard

                    </a>

                </div>

            </div>

            <!-- NOTIFIKASI -->
            @if (session('status') === 'password-updated')
                <x-ui.alert type="success" message="Kata sandi akunmu berhasil diperbarui." />
            @elseif (session('status') === 'address-added')
                <x-ui.alert type="success" message="Alamat dan titik pin lokasi baru berhasil disimpan ke Buku Alamat." />
            @elseif (session('status') === 'address-primary-updated')
                <x-ui.alert type="success" message="Alamat utama pengiriman berhasil diperbarui." />
            @elseif (session('status') === 'address-deleted')
                <x-ui.alert type="info" message="Alamat berhasil dihapus." />
            @endif

            @if ($errors->any())
                <x-ui.alert type="error" :message="$errors->first()" />
            @endif

            <!-- KONTEN UTAMA -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- KOLOM KIRI -->
                <div class="lg:col-span-5 space-y-6">

                    <!-- IDENTITAS AKUN -->
                    <div class="profile-card p-6 space-y-5">

                        <div class="flex items-center justify-between gap-3 border-b border-slate-100 pb-4">

                            <div class="flex items-center gap-3">

                                <div class="profile-icon">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.8">

                                        <path stroke-linecap="round"
                                              stroke-linejoin="round"
                                              d="M15.75 7.5a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0ZM4.5 20.25a7.5 7.5 0 0115 0"/>

                                    </svg>

                                </div>

                                <div>
                                    <h2 class="text-base font-extrabold text-slate-900">
                                        Identitas Akun
                                    </h2>

                                    <p class="text-[11px] text-slate-500 mt-0.5">
                                        Informasi pribadi akun
                                    </p>
                                </div>

                            </div>

                            <x-ui.status-tag tone="neutral">Terkunci</x-ui.status-tag>

                        </div>

                        <div class="space-y-4">

                            <div>

                                <label class="profile-label">
                                    Nama Lengkap
                                </label>

                                <input type="text"
                                       value="{{ Auth::user()->name }}"
                                       disabled
                                       class="profile-input font-semibold">

                            </div>

                            <div>

                                <label class="profile-label">
                                    Alamat Email
                                </label>

                                <input type="email"
                                       value="{{ Auth::user()->email }}"
                                       disabled
                                       class="profile-input font-semibold">

                            </div>

                            <div class="flex items-start gap-2 p-3 bg-slate-50 border border-slate-100 rounded-xl">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     width="17"
                                     height="17"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8"
                                     class="text-slate-500 shrink-0">

                                    <circle cx="12" cy="12" r="9"/>
                                    <path d="M12 11v5m0-8h.01"/>

                                </svg>

                                <p class="text-[11px] text-slate-500 leading-relaxed">
                                    Nama dan email terdaftar permanen untuk keamanan transaksi.
                                </p>

                            </div>

                        </div>

                    </div>

                    <!-- UBAH KATA SANDI -->
                    <div class="profile-card p-6 space-y-5">

                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">

                            <div class="profile-icon">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8">

                                    <rect x="5" y="10" width="14" height="11" rx="2"/>
                                    <path d="M8 10V7a4 4 0 118 0v3m-4 4v3"/>

                                </svg>

                            </div>

                            <div>

                                <h2 class="text-base font-extrabold text-slate-900">
                                    Ubah Kata Sandi
                                </h2>

                                <p class="text-[11px] text-slate-500 mt-0.5">
                                    Gunakan kombinasi huruf dan angka minimal 8 karakter.
                                </p>

                            </div>

                        </div>

                        <form method="post"
                              action="{{ route('password.update') }}"
                              class="space-y-4">

                            @csrf
                            @method('put')

                            <div>

                                <label class="profile-label">
                                    Password Saat Ini
                                </label>

                                <input type="password"
                                       name="current_password"
                                       required
                                       autocomplete="current-password"
                                       placeholder="Masukkan password saat ini"
                                       class="profile-input">

                                <x-input-error
                                    :messages="$errors->updatePassword->get('current_password')"
                                    class="mt-1" />

                            </div>

                            <div>

                                <label class="profile-label">
                                    Password Baru
                                </label>

                                <input type="password"
                                       name="password"
                                       required
                                       autocomplete="new-password"
                                       placeholder="Masukkan password baru"
                                       class="profile-input">

                                <x-input-error
                                    :messages="$errors->updatePassword->get('password')"
                                    class="mt-1" />

                            </div>

                            <div>

                                <label class="profile-label">
                                    Konfirmasi Password Baru
                                </label>

                                <input type="password"
                                       name="password_confirmation"
                                       required
                                       autocomplete="new-password"
                                       placeholder="Ulangi password baru"
                                       class="profile-input">

                                <x-input-error
                                    :messages="$errors->updatePassword->get('password_confirmation')"
                                    class="mt-1" />

                            </div>

                            <button type="submit"
                                    class="profile-button w-full">

                                Simpan Kata Sandi Baru

                            </button>

                        </form>

                    </div>

                </div>

                <!-- KOLOM KANAN -->
                <div class="lg:col-span-7 space-y-6">

                    <div class="profile-card p-6 space-y-6">

                        <!-- HEADER BUKU ALAMAT -->
                        <div class="flex items-center gap-3 border-b border-slate-100 pb-4">

                            <div class="profile-icon">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                     fill="none"
                                     viewBox="0 0 24 24"
                                     stroke="currentColor"
                                     stroke-width="1.8">

                                    <path stroke-linecap="round"
                                          stroke-linejoin="round"
                                          d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1116 0Z"/>

                                    <circle cx="12" cy="10" r="2.5"/>

                                </svg>

                            </div>

                            <div>

                                <h2 class="text-lg font-extrabold text-slate-900">
                                    Buku Alamat & Nomor Penerima
                                </h2>

                                <p class="text-xs text-slate-500 mt-0.5">
                                    Pilih Provinsi, Kota/Kabupaten, Kecamatan, dan Kelurahan.
                                </p>

                            </div>

                        </div>

                        <!-- DAFTAR ALAMAT -->
                        <div class="space-y-3">

                            @forelse (Auth::user()->addresses as $addr)

                                <div class="p-4 rounded-2xl border transition
                                    {{ $addr->is_primary
                                        ? 'border-blue-300 bg-blue-50/50'
                                        : 'border-slate-200 bg-white' }}">

                                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">

                                        <div class="space-y-2 min-w-0">

                                            <div class="flex flex-wrap items-center gap-2">

                                                <span class="px-2.5 py-1 bg-slate-900 text-white text-[11px] font-bold rounded-md">
                                                    {{ $addr->label }}
                                                </span>

                                                <span class="font-bold text-sm text-slate-900">
                                                    {{ $addr->recipient_name }}
                                                </span>

                                                <span class="text-xs text-slate-500">
                                                    • {{ $addr->recipient_phone }}
                                                </span>

                                                @if ($addr->is_primary)

                                                    <span class="px-2 py-1 bg-blue-100 text-blue-900 text-[10px] font-extrabold rounded-full">
                                                        UTAMA
                                                    </span>

                                                @endif

                                            </div>

                                            <p class="text-xs font-semibold text-slate-800 leading-relaxed">
                                                {{ $addr->full_address }}
                                            </p>

                                            <p class="text-[11px] text-slate-500">
                                                {{ $addr->region_summary }}
                                            </p>

                                            @if ($addr->latitude && $addr->longitude)

                                                <div class="inline-flex items-center gap-1.5 text-[11px] text-[#34547C] font-semibold">
                                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"/>
                                                        <circle cx="12" cy="10" r="2.5"/>
                                                    </svg>
                                                    Pin Peta Terpasang
                                                    ({{ number_format($addr->latitude, 4) }},
                                                    {{ number_format($addr->longitude, 4) }})
                                                </div>

                                            @endif

                                        </div>

                                        <div class="flex items-center gap-2 shrink-0">

                                            @if (!$addr->is_primary)

                                                <form action="{{ route('addresses.primary', $addr) }}"
                                                      method="POST">

                                                    @csrf
                                                    @method('PATCH')

                                                    <button type="submit"
                                                            class="profile-button-outline">

                                                        Jadikan Utama

                                                    </button>

                                                </form>

                                            @endif

                                            <form action="{{ route('addresses.destroy', $addr) }}"
                                                  method="POST"
                                                  onsubmit="return confirm('Hapus alamat ini?')">

                                                @csrf
                                                @method('DELETE')

                                                <button type="submit"
                                                        class="p-2 text-rose-500 hover:bg-rose-50 rounded-lg transition"
                                                        title="Hapus Alamat">

                                                    <svg xmlns="http://www.w3.org/2000/svg"
                                                         width="17"
                                                         height="17"
                                                         fill="none"
                                                         viewBox="0 0 24 24"
                                                         stroke="currentColor"
                                                         stroke-width="1.8">

                                                        <path stroke-linecap="round"
                                                              stroke-linejoin="round"
                                                              d="M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6m4-6v6"/>

                                                    </svg>

                                                </button>

                                            </form>

                                        </div>

                                    </div>

                                </div>

                            @empty

                                <div class="p-7 text-center bg-slate-50 rounded-2xl border border-dashed border-slate-300">

                                    <div class="w-11 h-11 mx-auto mb-3 rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-500">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                             width="22"
                                             height="22"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="1.7">

                                            <path d="M20 10c0 6-8 11-8 11S4 16 4 10a8 8 0 1116 0Z"/>
                                            <circle cx="12" cy="10" r="2.5"/>

                                        </svg>

                                    </div>

                                    <p class="text-sm font-bold text-slate-700">
                                        Belum ada alamat tersimpan
                                    </p>

                                    <p class="text-[11px] text-slate-500 mt-1">
                                        Tambahkan alamat untuk mempermudah proses pengiriman.
                                    </p>

                                </div>

                            @endforelse

                        </div>

                        <!-- FORM TAMBAH ALAMAT -->
                        <div class="pt-5 border-t border-slate-100 space-y-5">

                            <div class="flex flex-wrap items-center justify-between gap-3">

                                <h3 class="text-sm font-extrabold text-slate-900">
                                    + Tambah Alamat & Nomor Baru
                                </h3>

                                <button type="button"
                                        id="profile-btn-gps"
                                        class="profile-button-outline inline-flex items-center gap-2">

                                    <svg xmlns="http://www.w3.org/2000/svg"
                                         width="15"
                                         height="15"
                                         fill="none"
                                         viewBox="0 0 24 24"
                                         stroke="currentColor"
                                         stroke-width="1.8">

                                        <circle cx="12" cy="12" r="7"/>
                                        <circle cx="12" cy="12" r="2"/>
                                        <path d="M12 2v3m0 14v3M2 12h3m14 0h3"/>

                                    </svg>

                                    Deteksi Lokasi GPS Saya

                                </button>

                            </div>

                            <form action="{{ route('addresses.store') }}"
                                  method="POST"
                                  class="space-y-5">

                                @csrf

                                <!-- INFORMASI PENERIMA -->
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">

                                    <div>

                                        <label class="profile-label">
                                            Label Alamat
                                        </label>

                                        <select name="label"
                                                class="profile-input">

                                            <option value="Rumah">Rumah</option>
                                            <option value="Kantor">Kantor</option>
                                            <option value="Kos / Kontrakan">Kos / Kontrakan</option>
                                            <option value="Lainnya">Lainnya</option>

                                        </select>

                                    </div>

                                    <div>

                                        <label class="profile-label">
                                            Nama Penerima
                                        </label>

                                        <input type="text"
                                               name="recipient_name"
                                               value="{{ Auth::user()->name }}"
                                               required
                                               class="profile-input">

                                    </div>

                                    <div>

                                        <label class="profile-label">
                                            No. HP / WhatsApp
                                        </label>

                                        <input type="text"
                                               name="recipient_phone"
                                               placeholder="0812xxxxxxxx"
                                               required
                                               class="profile-input">

                                    </div>

                                </div>

                                <!-- PROVINSI DAN KOTA -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                                    <div>

                                        <label class="profile-label">
                                            1. Provinsi
                                        </label>

                                        <select name="province"
                                                id="select-province"
                                                required
                                                class="profile-input capitalize">

                                            <option value="">
                                                -- Pilih Provinsi --
                                            </option>

                                        </select>

                                    </div>

                                    <div>

                                        <label class="profile-label">
                                            2. Kota / Kabupaten
                                        </label>

                                        <select name="city"
                                                id="select-city"
                                                required
                                                disabled
                                                class="profile-input capitalize">

                                            <option value="">
                                                -- Pilih Provinsi Dulu --
                                            </option>

                                        </select>

                                    </div>

                                </div>

                                <!-- KECAMATAN DAN KELURAHAN -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">

                                    <div>

                                        <label class="profile-label">
                                            3. Kecamatan
                                        </label>

                                        <select name="district"
                                                id="select-district"
                                                required
                                                disabled
                                                class="profile-input capitalize">

                                            <option value="">
                                                -- Pilih Kota/Kabupaten Dulu --
                                            </option>

                                        </select>

                                    </div>

                                    <div>

                                        <label class="profile-label">
                                            4. Kelurahan / Desa
                                        </label>

                                        <select name="village"
                                                id="select-village"
                                                required
                                                disabled
                                                class="profile-input capitalize">

                                            <option value="">
                                                -- Pilih Kecamatan Dulu --
                                            </option>

                                        </select>

                                    </div>

                                </div>

                                <!-- PETA LOKASI -->
                                <div class="space-y-3">

                                    <div class="flex flex-wrap items-center justify-between gap-2">

                                        <label class="profile-label !mb-0">
                                            Titik Pin Lokasi Peta
                                        </label>

                                        <span id="map-status"
                                              class="text-[11px] font-semibold text-blue-900">

                                            Pilih ke-4 wilayah untuk mengarahkan peta

                                        </span>

                                    </div>

                                    <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl">

                                        <p class="text-[11px] text-slate-600 leading-relaxed">
                                            Pilih seluruh wilayah atau gunakan GPS.
                                            Geser pin navy pada peta untuk menentukan titik lokasi pengiriman yang tepat.
                                        </p>

                                    </div>

                                    <div id="profile-map"></div>

                                    <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">

                                        <span id="poi-count-text">
                                            Memuat patokan sekitar...
                                        </span>

                                        <span id="profile-coord-text"
                                              class="font-mono text-blue-900 font-bold">

                                            3.5113, 98.6378

                                        </span>

                                    </div>

                                    <input type="hidden"
                                           name="latitude"
                                           id="profile-lat"
                                           value="3.5113000">

                                    <input type="hidden"
                                           name="longitude"
                                           id="profile-lng"
                                           value="98.6378000">

                                </div>

                                <!-- DETAIL ALAMAT -->
                                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">

                                    <div class="sm:col-span-4">

                                        <label class="profile-label">
                                            Kode Pos
                                        </label>

                                        <input type="text"
                                               name="postal_code"
                                               id="input-postal"
                                               placeholder="Otomatis / Ketik"
                                               required
                                               class="profile-input font-semibold">

                                    </div>

                                    <div class="sm:col-span-8">

                                        <label class="profile-label">
                                            Detail Jalan, Gang, Blok, Nomor Rumah & Patokan
                                        </label>

                                        <input type="text"
                                               name="full_address"
                                               required
                                               placeholder="Contoh: Jl. Tembakau Raya No. 35, Perumnas Simalingkar"
                                               class="profile-input">

                                    </div>

                                </div>

                                <!-- SIMPAN ALAMAT -->
                                <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-slate-100">

                                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700 cursor-pointer">

                                        <input type="checkbox"
                                               name="is_primary"
                                               value="1"
                                               class="profile-checkbox">

                                        Jadikan sebagai Alamat Utama

                                    </label>

                                    <button type="submit"
                                            class="profile-button inline-flex items-center justify-center gap-2">

                                        <svg xmlns="http://www.w3.org/2000/svg"
                                             width="16"
                                             height="16"
                                             fill="none"
                                             viewBox="0 0 24 24"
                                             stroke="currentColor"
                                             stroke-width="2">

                                            <path stroke-linecap="round"
                                                  d="M12 5v14M5 12h14"/>

                                        </svg>

                                        Simpan Alamat Baru

                                    </button>

                                </div>

                            </form>

                        </div>

                    </div>

                </div>

            </div>

        </div>
    </div>

    <!-- JAVASCRIPT PETA DAN WILAYAH -->
    <script>
        document.addEventListener('DOMContentLoaded', async function () {

            const API_WILAYAH =
                'https://www.emsifa.com/api-wilayah-indonesia/api';

            const provSelect =
                document.getElementById('select-province');

            const citySelect =
                document.getElementById('select-city');

            const distSelect =
                document.getElementById('select-district');

            const villSelect =
                document.getElementById('select-village');

            const postalInput =
                document.getElementById('input-postal');

            // Koordinat dan kode pos Kecamatan Medan Tuntungan

            const MEDAN_TUNTUNGAN_EXACT = {

                'tanjung selamat': {
                    postal: '20134',
                    lat: 3.5326,
                    lng: 98.6094,
                    label: 'Jl. Flamboyan Raya, Tanjung Selamat'
                },

                'simalingkar b': {
                    postal: '20135',
                    lat: 3.4988,
                    lng: 98.6348,
                    label: 'Simalingkar B, Medan Tuntungan'
                },

                'simpang selayang': {
                    postal: '20135',
                    lat: 3.5288,
                    lng: 98.6258,
                    label: 'Jl. Jamin Ginting, Simpang Selayang'
                },

                'kemenangan tani': {
                    postal: '20136',
                    lat: 3.5212,
                    lng: 98.6214,
                    label: 'Jl. Bunga Lau, Kemenangan Tani'
                },

                'lau cih': {
                    postal: '20136',
                    lat: 3.5052,
                    lng: 98.6138,
                    label: 'Lau Cih, Medan Tuntungan'
                },

                'laucih': {
                    postal: '20136',
                    lat: 3.5052,
                    lng: 98.6138,
                    label: 'Lau Cih, Medan Tuntungan'
                },

                'namo gajah': {
                    postal: '20136',
                    lat: 3.4968,
                    lng: 98.6192,
                    label: 'Namo Gajah, Medan Tuntungan'
                },

                'namu gajah': {
                    postal: '20136',
                    lat: 3.4968,
                    lng: 98.6192,
                    label: 'Namo Gajah, Medan Tuntungan'
                },

                'sidomulyo': {
                    postal: '20137',
                    lat: 3.5138,
                    lng: 98.6188,
                    label: 'Sidomulyo, Medan Tuntungan'
                },

                'ladang bambu': {
                    postal: '20138',
                    lat: 3.4918,
                    lng: 98.6278,
                    label: 'Ladang Bambu, Medan Tuntungan'
                },

                'baru ladang bambu': {
                    postal: '20138',
                    lat: 3.4918,
                    lng: 98.6278,
                    label: 'Ladang Bambu, Medan Tuntungan'
                },

                'mangga': {
                    postal: '20141',
                    lat: 3.5113,
                    lng: 98.6378,
                    label: 'Jl. Tembakau Raya, Perumnas Simalingkar'
                }

            };

            // Koordinat awal peta

            const defaultLat = 3.5113000;
            const defaultLng = 98.6378000;

            const map = L.map('profile-map').setView(
                [defaultLat, defaultLng],
                16
            );

            L.tileLayer(
                'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 19
                }
            ).addTo(map);

            // Pin utama berwarna navy

            const mainPinIcon = L.divIcon({

                className: 'custom-main-pin',

                html: `
                    <div style="
                        background: #0b1930;
                        width: 30px;
                        height: 30px;
                        border-radius: 50% 50% 50% 0;
                        transform: rotate(-45deg);
                        border: 3px solid white;
                        box-shadow: 0 3px 8px rgba(11,25,48,0.4);
                    ">
                    </div>
                `,

                iconSize: [30, 30],

                iconAnchor: [15, 30]

            });

            const marker = L.marker(
                [defaultLat, defaultLng],
                {
                    draggable: true,
                    icon: mainPinIcon,
                    zIndexOffset: 1000
                }
            ).addTo(map);

            const poiLayerGroup = L.layerGroup().addTo(map);

            // Format nama wilayah

            function formatLabel(str) {

                return String(str || '')
                    .trim()
                    .toLowerCase()
                    .split(/\s+/)
                    .map(w => w.charAt(0).toUpperCase() + w.slice(1))
                    .join(' ');

            }

            // Mengamankan teks dari API sebelum ditampilkan

            function escapeHtml(value) {

                const element = document.createElement('div');

                element.textContent = String(value || '');

                return element.innerHTML;

            }

            // Memuat patokan sekitar lokasi

            async function loadNearbyLandmarks(lat, lng) {

                poiLayerGroup.clearLayers();

                const poiStatusEl =
                    document.getElementById('poi-count-text');

                poiStatusEl.textContent =
                    'Memuat patokan sekitar...';

                const query = `[out:json][timeout:12];(

                    node["shop"](around:2000,${lat},${lng});

                    way["shop"](around:2000,${lat},${lng});

                    node["amenity"~"bank|pharmacy|fuel|place_of_worship|school|hospital|clinic|marketplace"](around:2000,${lat},${lng});

                    way["amenity"~"bank|pharmacy|fuel|place_of_worship|school|hospital|clinic|marketplace"](around:2000,${lat},${lng});

                    node["name"~"Alfamart|Alfamidi|Indomaret|Ido|Swalayan|Pegadaian|BRI|BNI|BCA|Mandiri",i](around:2500,${lat},${lng});

                    way["name"~"Alfamart|Alfamidi|Indomaret|Ido|Swalayan|Pegadaian|BRI|BNI|BCA|Mandiri",i](around:2500,${lat},${lng});

                );out center 50;`;

                const endpoints = [

                    'https://overpass-api.de/api/interpreter',

                    'https://overpass.kumi.systems/api/interpreter'

                ];

                for (const endpoint of endpoints) {

                    try {

                        const res = await fetch(endpoint, {

                            method: 'POST',

                            body: 'data=' + encodeURIComponent(query)

                        });

                        if (!res.ok) continue;

                        const data = await res.json();

                        if (data && data.elements) {

                            let count = 0;

                            data.elements.forEach(el => {

                                const elLat =
                                    el.lat || el.center?.lat;

                                const elLng =
                                    el.lon || el.center?.lon;

                                if (!elLat || !elLng) return;

                                const rawName =
                                    el.tags?.name || el.tags?.brand;

                                if (!rawName) return;

                                count++;

                                const combined = (
                                    rawName + ' ' +
                                    (el.tags?.shop || '') + ' ' +
                                    (el.tags?.amenity || '')
                                ).toLowerCase();

                                let emoji = '';

                                let borderColor = '#34547C';

                                let textColor = '#0B1930';

                                const safeName = escapeHtml(rawName);

                                const poiIcon = L.divIcon({

                                    className: 'poi-badge',

                                    html: `
                                        <div style="
                                            background: white;
                                            border: 1.5px solid ${borderColor};
                                            border-radius: 999px;
                                            padding: 2px 7px;
                                            font-size: 10px;
                                            font-weight: 700;
                                            color: ${textColor};
                                            white-space: nowrap;
                                            box-shadow: 0 2px 5px rgba(11,25,48,0.15);
                                        ">
                                            ${emoji} ${safeName}
                                        </div>
                                    `,

                                    iconAnchor: [25, 10]

                                });

                                L.marker(
                                    [elLat, elLng],
                                    { icon: poiIcon }
                                )
                                    .bindPopup(
                                        `<strong>${safeName}</strong>`
                                    )
                                    .on('click', () =>
                                        syncPos(
                                            elLat,
                                            elLng,
                                            null,
                                            false
                                        )
                                    )
                                    .addTo(poiLayerGroup);

                            });

                            poiStatusEl.textContent = count > 0

                                ? `${count} patokan sekitar ditampilkan`

                                : 'Geser pin navy ke gang/rumah tujuan';

                            return;

                        }

                    } catch (e) {

                        // Lanjut ke endpoint berikutnya.

                    }

                }

                poiStatusEl.textContent =
                    'Geser pin navy ke gang/rumah tujuan';

            }

            // Sinkronisasi koordinat peta

            function syncPos(
                lat,
                lng,
                zoomLevel = null,
                fetchPoi = false
            ) {

                if (zoomLevel) {

                    map.flyTo([lat, lng], zoomLevel);

                }

                marker.setLatLng([lat, lng]);

                document.getElementById('profile-lat').value =
                    lat.toFixed(7);

                document.getElementById('profile-lng').value =
                    lng.toFixed(7);

                document.getElementById('profile-coord-text').textContent =
                    `${lat.toFixed(4)}, ${lng.toFixed(4)}`;

                if (fetchPoi) {

                    loadNearbyLandmarks(lat, lng);

                }

            }

            // Mengisi kode pos secara otomatis

            async function autoFillPostalCode(
                villName,
                distName
            ) {

                const key =
                    villName.toLowerCase().trim();

                const distKey =
                    distName.toLowerCase().trim();

                if (
                    distKey.includes('medan tuntungan') &&
                    MEDAN_TUNTUNGAN_EXACT[key]
                ) {

                    postalInput.value =
                        MEDAN_TUNTUNGAN_EXACT[key].postal;

                    return postalInput.value;

                }

                try {

                    const res = await fetch(
                        `https://kodepos.vercel.app/search?q=${encodeURIComponent(`${villName} ${distName}`)}`
                    );

                    const json = await res.json();

                    if (
                        json &&
                        json.data &&
                        json.data.length > 0
                    ) {

                        const match = json.data.find(d =>

                            d.village.toLowerCase().includes(key) &&

                            d.district.toLowerCase().includes(distKey)

                        ) || json.data.find(d =>

                            d.village.toLowerCase().includes(key)

                        ) || json.data[0];

                        if (match && match.code) {

                            postalInput.value = match.code;

                            return match.code;

                        }

                    }

                } catch (e) {

                    // Kode pos tetap dapat diisi manual.

                }

                return postalInput.value;

            }

            // Mengarahkan peta setelah empat wilayah dipilih

            async function flyWhenAllFourSelected() {

                const prov = provSelect.value;

                const city = citySelect.value;

                const dist = distSelect.value;

                const vill = villSelect.value;

                if (!prov || !city || !dist || !vill) return;

                const statusEl =
                    document.getElementById('map-status');

                const key =
                    vill.toLowerCase().trim();

                const distKey =
                    dist.toLowerCase().trim();

                if (
                    distKey.includes('medan tuntungan') &&
                    MEDAN_TUNTUNGAN_EXACT[key]
                ) {

                    const exact =
                        MEDAN_TUNTUNGAN_EXACT[key];

                    syncPos(
                        exact.lat,
                        exact.lng,
                        16,
                        true
                    );

                    statusEl.textContent =
                        `✓ Peta di Kel. ${formatLabel(vill)} (${exact.label})`;

                    return;

                }

                statusEl.textContent =
                    `Mengarahkan peta ke Kel. ${formatLabel(vill)}...`;

                const postal = postalInput.value;

                try {

                    const query = postal

                        ? `${vill}, ${dist}, ${city}, ${postal}, Indonesia`

                        : `Kelurahan ${vill}, Kecamatan ${dist}, ${city}, ${prov}, Indonesia`;

                    const res = await fetch(

                        `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(query)}`

                    );

                    const data = await res.json();

                    if (data && data.length > 0) {

                        syncPos(

                            parseFloat(data[0].lat),

                            parseFloat(data[0].lon),

                            16,

                            true

                        );

                        statusEl.textContent =
                            `✓ Peta di Kel. ${formatLabel(vill)}`;

                        return;

                    }

                    const res2 = await fetch(

                        `https://nominatim.openstreetmap.org/search?format=json&limit=1&q=${encodeURIComponent(`${dist}, ${city}, ${prov}, Indonesia`)}`

                    );

                    const data2 = await res2.json();

                    if (data2 && data2.length > 0) {

                        syncPos(

                            parseFloat(data2[0].lat),

                            parseFloat(data2[0].lon),

                            15,

                            true

                        );

                        statusEl.textContent =
                            `✓ Peta di Kec. ${formatLabel(dist)}`;

                    }

                } catch (e) {

                    statusEl.textContent = '';

                }

            }

            // Memuat daftar provinsi

            try {

                const res = await fetch(
                    `${API_WILAYAH}/provinces.json`
                );

                const provinces = await res.json();

                provinces.forEach(p => {

                    const label = formatLabel(p.name);

                    const opt = new Option(label, label);

                    opt.dataset.id = p.id;

                    provSelect.add(opt);

                });

            } catch (e) {

                // API wilayah tidak dapat diakses.

            }

            // Memuat kota atau kabupaten

            provSelect.addEventListener(
                'change',
                async function () {

                    const provId =
                        this.options[this.selectedIndex]?.dataset?.id;

                    citySelect.innerHTML =
                        '<option value="">Memuat Kota/Kabupaten...</option>';

                    citySelect.disabled = true;

                    distSelect.innerHTML =
                        '<option value="">-- Pilih Kota/Kabupaten Dulu --</option>';

                    distSelect.disabled = true;

                    villSelect.innerHTML =
                        '<option value="">-- Pilih Kecamatan Dulu --</option>';

                    villSelect.disabled = true;

                    postalInput.value = '';

                    if (!provId) {

                        citySelect.innerHTML =
                            '<option value="">-- Pilih Provinsi Dulu --</option>';

                        return;

                    }

                    const res = await fetch(
                        `${API_WILAYAH}/regencies/${provId}.json`
                    );

                    const regencies = await res.json();

                    citySelect.innerHTML =
                        '<option value="">-- Pilih Kota / Kabupaten --</option>';

                    regencies.forEach(r => {

                        const label = formatLabel(r.name);

                        const opt = new Option(label, label);

                        opt.dataset.id = r.id;

                        citySelect.add(opt);

                    });

                    citySelect.disabled = false;

                }
            );

            // Memuat kecamatan

            citySelect.addEventListener(
                'change',
                async function () {

                    const cityId =
                        this.options[this.selectedIndex]?.dataset?.id;

                    distSelect.innerHTML =
                        '<option value="">Memuat Kecamatan...</option>';

                    distSelect.disabled = true;

                    villSelect.innerHTML =
                        '<option value="">-- Pilih Kecamatan Dulu --</option>';

                    villSelect.disabled = true;

                    postalInput.value = '';

                    if (!cityId) {

                        distSelect.innerHTML =
                            '<option value="">-- Pilih Kota/Kabupaten Dulu --</option>';

                        return;

                    }

                    const res = await fetch(
                        `${API_WILAYAH}/districts/${cityId}.json`
                    );

                    const districts = await res.json();

                    distSelect.innerHTML =
                        '<option value="">-- Pilih Kecamatan --</option>';

                    districts.forEach(d => {

                        const label = formatLabel(d.name);

                        const opt = new Option(label, label);

                        opt.dataset.id = d.id;

                        distSelect.add(opt);

                    });

                    distSelect.disabled = false;

                }
            );

            // Memuat kelurahan atau desa

            distSelect.addEventListener(
                'change',
                async function () {

                    const distId =
                        this.options[this.selectedIndex]?.dataset?.id;

                    villSelect.innerHTML =
                        '<option value="">Memuat Kelurahan / Desa...</option>';

                    villSelect.disabled = true;

                    postalInput.value = '';

                    if (!distId) {

                        villSelect.innerHTML =
                            '<option value="">-- Pilih Kecamatan Dulu --</option>';

                        return;

                    }

                    const res = await fetch(
                        `${API_WILAYAH}/villages/${distId}.json`
                    );

                    const villages = await res.json();

                    villSelect.innerHTML =
                        '<option value="">-- Pilih Kelurahan / Desa --</option>';

                    villages.forEach(v => {

                        const label = formatLabel(v.name);

                        const opt = new Option(label, label);

                        opt.dataset.id = v.id;

                        villSelect.add(opt);

                    });

                    villSelect.disabled = false;

                }
            );

            // Setelah kelurahan dipilih

            villSelect.addEventListener(
                'change',
                async function () {

                    const villName = this.value;

                    const distName = distSelect.value;

                    if (!villName) return;

                    await autoFillPostalCode(
                        villName,
                        distName
                    );

                    await flyWhenAllFourSelected();

                }
            );

            // Geser pin lokasi

            marker.on('dragend', () => {

                const pos = marker.getLatLng();

                syncPos(
                    pos.lat,
                    pos.lng,
                    null,
                    true
                );

            });

            // Klik lokasi pada peta

            map.on('click', (e) => {

                syncPos(

                    e.latlng.lat,

                    e.latlng.lng,

                    null,

                    true

                );

            });

            // Deteksi lokasi GPS

            document.getElementById('profile-btn-gps')
                .addEventListener('click', () => {

                    if (navigator.geolocation) {

                        navigator.geolocation.getCurrentPosition(

                            (pos) => {

                                syncPos(

                                    pos.coords.latitude,

                                    pos.coords.longitude,

                                    16,

                                    true

                                );

                            },

                            () => alert(
                                'Izin GPS ditolak. Silakan lengkapi 4 pilihan wilayah di atas.'
                            )

                        );

                    }

                });

            // Memuat patokan lokasi awal

            loadNearbyLandmarks(
                defaultLat,
                defaultLng
            );

        });
    </script>

</x-app-layout>