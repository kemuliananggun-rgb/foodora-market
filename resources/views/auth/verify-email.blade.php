
<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <meta name="csrf-token"
          content="{{ csrf_token() }}">

    <title>Verifikasi Email | Foodora Market</title>

    <link rel="preconnect"
          href="https://fonts.bunny.net">

    <link href="https://fonts.bunny.net/css?family=plus-jakarta-sans:400,500,600,700,800&display=swap"
          rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>

    <style>

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #f4f6fa;
            color: #0b1930;
        }

        .otp-input {
            width: 100%;
            min-width: 0;
            height: 58px;
            text-align: center;
            font-size: 24px;
            font-weight: 800;
            border: 1px solid #cbd5e1;
            border-radius: 12px;
            background: #f8fafc;
            color: #0b1930;
            outline: none;
            transition: all .2s ease;
        }

        .otp-input:focus {
            border-color: #0b1930;
            background: #ffffff;
            box-shadow: 0 0 0 3px rgba(11,25,48,.08);
        }

        button:disabled {
            opacity: .5;
            cursor: not-allowed;
        }

    </style>

</head>

<body class="min-h-screen">

    <header class="bg-white border-b border-slate-200">

        <div class="max-w-7xl mx-auto px-6 py-5">

            <a href="{{ route('home') }}"
               class="inline-flex items-center gap-3">

                <div class="w-12 h-12 rounded-2xl bg-[#0b1930] text-white flex items-center justify-center">

                    <svg class="w-6 h-6"
                         fill="none"
                         stroke="currentColor"
                         viewBox="0 0 24 24">

                        <path stroke-width="1.7"
                              stroke-linecap="round"
                              stroke-linejoin="round"
                              d="M4 3v6a4 4 0 008 0V3M8 3v18M20 3c-4 0-5 4-5 8v2h5M20 3v18"/>

                    </svg>

                </div>

                <div>

                    <h1 class="text-2xl font-extrabold">
                        Foodora.
                    </h1>

                    <p class="text-[10px] tracking-[3px] font-bold text-slate-400">
                        FOOD MARKETPLACE
                    </p>

                </div>

            </a>

        </div>

    </header>

    <main class="min-h-[80vh] flex items-center justify-center px-5 py-12">

        <div class="w-full max-w-lg bg-white border border-slate-200 rounded-[28px] p-6 sm:p-10 shadow-sm">

            <div class="w-20 h-20 mx-auto bg-slate-100 rounded-3xl flex items-center justify-center mb-6">

                <svg class="w-10 h-10"
                     fill="none"
                     stroke="currentColor"
                     viewBox="0 0 24 24">

                    <path stroke-linecap="round"
                          stroke-linejoin="round"
                          stroke-width="1.6"
                          d="M3 8l9 6 9-6M5 5h14a2 2 0 012 2v10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2z"/>

                </svg>

            </div>

            <div class="text-center">

                <h2 class="text-2xl font-extrabold">
                    Verifikasi Email Kamu
                </h2>

                <p class="text-sm text-slate-500 leading-7 mt-3">

                    @if(auth()->user()->hasRole('vendor'))

                        Masukkan kode OTP untuk memverifikasi email
                        dan mengaktifkan toko kamu di Foodora Market.

                    @else

                        Masukkan 6 digit kode OTP yang telah
                        dikirimkan ke alamat email kamu.

                    @endif

                </p>

            </div>

            <div class="bg-slate-50 border border-slate-100 rounded-2xl p-4 text-center mt-6">

                <p class="text-xs text-slate-500">
                    Alamat email akun
                </p>

                <p class="font-bold text-sm mt-2 break-all">
                    {{ auth()->user()->email }}
                </p>

            </div>

            @if(session('status') === 'verification-otp-sent')

                <div class="bg-emerald-50 border border-emerald-100 text-emerald-700 rounded-xl p-4 mt-5 text-sm leading-6">

                    Kode OTP berhasil dikirim.
                    Silakan periksa kotak masuk email kamu.

                    @if (config('mail.default') === 'log')
                        <br>
                        Mode lokal: kode OTP tercatat di
                        <code>storage/logs/laravel.log</code>.
                    @endif

                </div>

            @endif

            @if(session('error'))

                <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mt-5 text-sm leading-6">

                    {{ session('error') }}

                </div>

            @endif

            @if($errors->any())

                <div class="bg-red-50 border border-red-100 text-red-700 rounded-xl p-4 mt-5 text-sm leading-6">

                    {{ $errors->first() }}

                </div>

            @endif

            <form method="POST"
                  action="{{ route('verification.verify') }}"
                  id="otpForm"
                  class="mt-7">

                @csrf

                <label class="block text-sm font-bold text-center mb-4">

                    Masukkan Kode OTP

                </label>

                <div class="grid grid-cols-6 gap-2 sm:gap-3">

                    @for($i = 0; $i < 6; $i++)

                        <input type="text"
                               class="otp-input"
                               inputmode="numeric"
                               pattern="[0-9]*"
                               maxlength="1"
                               autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                               aria-label="Digit OTP {{ $i + 1 }}">

                    @endfor

                </div>

                <input type="hidden"
                       name="otp"
                       id="otpValue">

                <p id="otpError"
                   class="hidden text-red-600 text-xs text-center mt-3">

                    Silakan masukkan 6 digit kode OTP.

                </p>

                <p class="text-xs text-slate-400 text-center mt-4">

                    Kode OTP berlaku selama 5 menit.

                </p>

                <button type="submit"
                        id="verifyButton"
                        class="w-full mt-6 bg-[#0b1930] hover:bg-[#243f63] text-white font-bold text-sm rounded-xl px-5 py-4 transition">

                    Verifikasi Email

                </button>

            </form>

            <div class="mt-6 text-center">

                <p class="text-sm text-slate-500">

                    Belum menerima kode OTP?

                </p>

                <form method="POST"
                      action="{{ route('verification.send') }}"
                      class="mt-3">

                    @csrf

                    <button type="submit"
                            id="resendButton"
                            class="font-bold text-sm text-[#0b1930] hover:underline">

                        Kirim Ulang Kode OTP

                    </button>

                </form>

                <p id="countdown"
                   class="text-xs text-slate-400 mt-2">

                </p>

            </div>

            <div class="mt-6 p-4 bg-slate-50 rounded-xl text-center">

                <p class="text-xs text-slate-500 leading-6">

                    Periksa folder spam atau junk jika kode OTP
                    belum masuk ke email kamu.

                    Jangan berikan kode OTP kepada siapa pun.

                </p>

            </div>

            <form method="POST"
                  action="{{ route('logout') }}"
                  class="mt-6 text-center">

                @csrf

                <button type="submit"
                        class="text-sm font-bold text-slate-600 hover:text-[#0b1930]">

                    Keluar dari akun

                </button>

            </form>

        </div>

    </main>

    <footer class="text-center text-xs text-slate-400 pb-8">

        &copy; {{ date('Y') }} Foodora Market.

    </footer>

    <script>

        const inputs = Array.from(
            document.querySelectorAll('.otp-input')
        );

        const otpForm = document.getElementById('otpForm');
        const otpValue = document.getElementById('otpValue');
        const otpError = document.getElementById('otpError');
        const verifyButton = document.getElementById('verifyButton');

        function updateOTP() {

            otpValue.value = inputs
                .map(input => input.value.replace(/\D/g, '').slice(0, 1))
                .join('');

            otpError.classList.add('hidden');
        }

        function fillOTP(value, startIndex = 0) {

            const firstIndex = Math.max(
                0,
                Math.min(startIndex, inputs.length - 1)
            );

            const digits = String(value)
                .replace(/\D/g, '')
                .slice(0, inputs.length - firstIndex)
                .split('');

            for (let index = firstIndex; index < inputs.length; index++) {

                inputs[index].value = '';

            }

            digits.forEach((digit, index) => {

                inputs[firstIndex + index].value = digit;

            });

            updateOTP();

            const nextIndex = Math.min(
                firstIndex + digits.length,
                inputs.length - 1
            );

            inputs[nextIndex].focus();

        }

        inputs.forEach((input, index) => {

            input.addEventListener('input', function () {

                const value = this.value.replace(/\D/g, '');

                if (value.length > 1) {

                    fillOTP(value, index);

                    return;
                }

                this.value = value.slice(0, 1);

                if (
                    this.value &&
                    index < inputs.length - 1
                ) {

                    inputs[index + 1].focus();
                }

                updateOTP();

            });

            input.addEventListener('keydown', function (event) {

                if (
                    event.key === 'Backspace' &&
                    !this.value &&
                    index > 0
                ) {

                    inputs[index - 1].focus();
                }

                if (
                    event.key === 'ArrowLeft' &&
                    index > 0
                ) {

                    inputs[index - 1].focus();
                }

                if (
                    event.key === 'ArrowRight' &&
                    index < inputs.length - 1
                ) {

                    inputs[index + 1].focus();
                }

            });

            input.addEventListener('focus', function () {

                this.select();

            });

            input.addEventListener('paste', function (event) {

                event.preventDefault();

                const pasted = event.clipboardData
                    .getData('text')
                    .replace(/\D/g, '');

                if (!pasted) {
                    return;
                }

                event.preventDefault();

                if (pasted.length >= inputs.length) {

                    fillOTP(pasted, 0);

                } else {
                    fillOTP(pasted, index);
                }

            });

        });

        otpForm.addEventListener('submit', function (event) {

            updateOTP();

            if (!/^\d{6}$/.test(otpValue.value)) {

                event.preventDefault();

                otpError.classList.remove('hidden');

                return;
            }

            verifyButton.disabled = true;

            verifyButton.textContent = 'Memverifikasi...';

        });

        /*
        |--------------------------------------------------------------------------
        | Countdown Kirim Ulang OTP
        |--------------------------------------------------------------------------
        */

        const resendButton = document.getElementById('resendButton');

        const countdown = document.getElementById('countdown');

        const resendAt = @json(
            auth()->user()->email_otp_sent_at &&
            auth()->user()->email_otp_address === auth()->user()->email
                ? auth()->user()->email_otp_sent_at
                    ->copy()
                    ->addSeconds(60)
                    ->timestamp
                : 0
        );

        const serverNow = @json(now()->timestamp);

        const clockOffset = serverNow - Math.floor(Date.now() / 1000);

        function updateCountdown() {

            const now = Math.floor(Date.now() / 1000) + clockOffset;

            const remaining = Math.max(
                0,
                resendAt - now
            );

            if (remaining > 0) {

                resendButton.disabled = true;

                countdown.textContent =
                    'Kirim ulang dalam ' + remaining + ' detik';

            } else {

                resendButton.disabled = false;

                countdown.textContent = '';
            }

        }

        updateCountdown();

        setInterval(updateCountdown, 1000);

        inputs[0].focus();

    </script>

</body>

</html>
