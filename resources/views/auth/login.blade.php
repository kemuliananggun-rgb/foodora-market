<x-guest-layout>
    <div x-data="{ role: @js(in_array(old('login_intent'), ['customer', 'vendor'], true) ? old('login_intent') : ''), showPassword: false }">
        <div class="mb-6">
            <h1 class="text-2xl font-extrabold tracking-tight text-[#0B1930]">
                Masuk ke Foodora Market
            </h1>
            <p class="text-sm text-[#57534E] mt-1.5">
                Pilih tujuan masuk Anda dan masukkan kredensial akun.
            </p>
        </div>

        <x-auth-session-status class="mb-4" :status="session('status')" />

        <form method="POST" action="{{ route('login') }}" class="space-y-5">
            @csrf

            <input type="hidden" name="login_intent" :value="role">

            {{-- Pilihan Role (opsional) --}}
            <div>
                <span class="block text-xs font-bold text-[#1F2937] mb-2">
                    Masuk sebagai (opsional)
                </span>
                <div class="grid grid-cols-2 gap-2.5">
                    <button type="button"
                            @click="role = (role === 'customer' ? '' : 'customer')"
                            :class="role === 'customer'
                                ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]'
                                : 'bg-white border border-[#E7E5E4] text-[#57534E] hover:border-[#34547C]'"
                            class="flex flex-col items-center justify-center gap-1.5 py-3 px-2 rounded-[12px] text-xs font-bold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="8" r="4"/>
                            <path stroke-linecap="round" d="M5 20a7 7 0 0114 0"/>
                        </svg>
                        <span>Pelanggan</span>
                    </button>

                    <button type="button"
                            @click="role = (role === 'vendor' ? '' : 'vendor')"
                            :class="role === 'vendor'
                                ? 'bg-[#EAF0F8] border-2 border-[#0B1930] text-[#0B1930]'
                                : 'bg-white border border-[#E7E5E4] text-[#57534E] hover:border-[#34547C]'"
                            class="flex flex-col items-center justify-center gap-1.5 py-3 px-2 rounded-[12px] text-xs font-bold transition">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9l2-6h14l2 6M4 10v11h16V10M9 21v-7h6v7"/>
                        </svg>
                        <span>Seller</span>
                    </button>
                </div>
                <p class="text-[11px] text-[#57534E] mt-2">
                    Tidak perlu memilih jika Anda admin atau sudah tahu akun Anda. Kami akan mengarahkan Anda sesuai akun.
                </p>
            </div>

            {{-- Email --}}
            <div>
                <label for="email" class="foodora-label">
                    Alamat Email
                </label>
                <div class="relative">
                    <div class="foodora-input-icon !left-3.5 pointer-events-none">
                        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="3" y="5" width="18" height="14" rx="2"/>
                            <path stroke-linecap="round" d="M3 7l9 6 9-6"/>
                        </svg>
                    </div>
                    <input id="email"
                           type="email"
                           name="email"
                           value="{{ old('email') }}"
                           required
                           autofocus
                           autocomplete="username"
                           placeholder="nama@email.com"
                           maxlength="255"
                           class="foodora-input !pl-11 @error('email') foodora-invalid @enderror">
                </div>
                <x-input-error :messages="$errors->get('email')" class="mt-2" />
            </div>

            {{-- Kata Sandi --}}
            <div>
                <div class="flex items-center justify-between gap-2">
                    <label for="password" class="foodora-label">
                        Kata Sandi
                    </label>
                    @if (Route::has('password.request'))
                        <a href="{{ route('password.request') }}"
                           class="text-xs font-semibold text-[#34547C] hover:text-[#0B1930] hover:underline mb-2">
                            Lupa kata sandi?
                        </a>
                    @endif
                </div>

                <div class="relative">
                    <div class="foodora-input-icon !left-3.5 pointer-events-none">
                        <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <rect x="4" y="11" width="16" height="10" rx="2"/>
                            <path stroke-linecap="round" d="M8 11V7a4 4 0 118 0v4"/>
                        </svg>
                    </div>
                    <input id="password"
                           :type="showPassword ? 'text' : 'password'"
                           name="password"
                           required
                           autocomplete="current-password"
                           placeholder="Masukkan kata sandi"
                           class="foodora-input foodora-password !pl-11 @error('password') foodora-invalid @enderror">

                    <button type="button"
                            @click="showPassword = !showPassword"
                            :aria-label="showPassword ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'"
                            class="foodora-password-toggle">
                        <svg x-show="!showPassword" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                        <svg x-show="showPassword" x-cloak class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a3 3 0 004.24 4.24M9.88 5.09A10.94 10.94 0 0112 5c6.5 0 10 7 10 7a16.87 16.87 0 01-4.12 5.07M6.61 6.61A16.82 16.82 0 002 12s3.5 7 10 7a10.94 10.94 0 004.12-.81"/>
                        </svg>
                    </button>
                </div>
                <x-input-error :messages="$errors->get('password')" class="mt-2" />
            </div>

            {{-- Remember Me --}}
            <div class="flex items-center justify-between">
                <label for="remember_me" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="remember_me"
                           type="checkbox"
                           name="remember"
                           class="rounded border-[#A8A29E]"
                           {{ old('remember') ? 'checked' : '' }}>
                    <span class="text-xs font-medium text-[#57534E]">Ingat saya</span>
                </label>
            </div>

            {{-- Tombol Masuk --}}
            <button type="submit" class="foodora-button w-full">
                <span>Masuk</span>
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6l6 6-6 6"/>
                </svg>
            </button>
        </form>

        {{-- Tautan Daftar --}}
        @if (Route::has('register'))
            <div class="mt-6 pt-5 border-t border-[#E7E5E4] text-center">
                <p class="text-xs text-[#57534E] mb-3">
                    Belum punya akun Foodora Market?
                </p>
                <a href="{{ route('register') }}"
                   class="w-full inline-flex items-center justify-center gap-2 h-[42px] px-4 bg-white border-[1.5px] border-[#0B1930] rounded-[10px] text-sm font-semibold text-[#0B1930] hover:bg-[#EAF0F8] transition">
                    Daftar Akun Baru
                </a>
            </div>
        @endif
    </div>
</x-guest-layout>
