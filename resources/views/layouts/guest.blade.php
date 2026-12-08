<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1930">

    <title>{{ config('app.name', 'Foodora Market') }}</title>

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap"
          rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>

    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            50: '#F1F5FA',
                            100: '#E2EAF4',
                            200: '#C4D2E5',
                            300: '#A0B4D0',
                            400: '#7893B7',
                            500: '#526F99',
                            600: '#36537D',
                            700: '#243C5E',
                            800: '#162B4D',
                            900: '#0B1930',
                            950: '#071222'
                        }
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif']
                    }
                }
            }
        };
    </script>

    <!-- Alpine.js -->
    <script defer
        src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js">
    </script>

    <!-- Lucide Icons -->
    <script defer
        src="https://unpkg.com/lucide@0.468.0/dist/umd/lucide.min.js">
    </script>

    <style>
        :root {
            --navy-dark: #0B1930;
            --navy: #34547C;
            --navy-light: #34547C;
            --white: #FFFFFF;
            --border: #E7E5E4;
            --muted: #57534E;
        }

        * {
            box-sizing: border-box;
        }

        html {
            width: 100%;
            min-height: 100%;
            scroll-behavior: smooth;
            overflow-x: hidden;
        }

        body {
            width: 100%;
            min-height: 100vh;
            margin: 0;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: #F5F7FA;
            color: #1F2937;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        button,
        input,
        textarea,
        select {
            font-family: inherit;
        }

        [x-cloak] {
            display: none !important;
        }

        /*
        |--------------------------------------------------------------------------
        | Main Authentication Layout
        |--------------------------------------------------------------------------
        */

        .auth-layout {
            display: grid;
            grid-template-columns: minmax(0, 46%) minmax(0, 54%);
            width: 100%;
            min-height: 100vh;
            min-height: 100dvh;
        }

        /*
        |--------------------------------------------------------------------------
        | Branding Panel
        |--------------------------------------------------------------------------
        */

        .brand-panel {
            position: sticky;
            top: 0;
            height: 100vh;
            height: 100dvh;
            min-width: 0;
            overflow: hidden;

            background:
                radial-gradient(
                    circle at 90% 15%,
                    rgba(76, 119, 190, 0.25),
                    transparent 40%
                ),
                radial-gradient(
                    circle at 5% 90%,
                    rgba(76, 119, 190, 0.15),
                    transparent 35%
                ),
                linear-gradient(
                    145deg,
                    #071222 0%,
                    #0B1930 45%,
                    #1B365C 100%
                );

            display: flex;
            flex-direction: column;
            justify-content: space-between;

            padding: clamp(24px, 4vh, 45px)
                     clamp(28px, 4vw, 72px);
        }

        .brand-pattern {
            position: absolute;
            inset: 0;

            background-image:
                linear-gradient(
                    rgba(255, 255, 255, 0.025) 1px,
                    transparent 1px
                ),
                linear-gradient(
                    90deg,
                    rgba(255, 255, 255, 0.025) 1px,
                    transparent 1px
                );

            background-size: 42px 42px;
            pointer-events: none;
        }

        .brand-circle {
            position: absolute;
            width: 460px;
            height: 460px;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 50%;
            top: -200px;
            right: -180px;
            pointer-events: none;
        }

        .brand-circle-two {
            position: absolute;
            width: 360px;
            height: 360px;
            border: 1px solid rgba(255, 255, 255, 0.07);
            border-radius: 50%;
            bottom: -220px;
            left: -130px;
            pointer-events: none;
        }

        .brand-glow {
            position: absolute;
            width: 280px;
            height: 280px;
            border-radius: 50%;
            background: rgba(59, 130, 246, 0.12);
            filter: blur(85px);
            right: -80px;
            bottom: 10%;
            pointer-events: none;
        }

        .brand-content {
            position: relative;
            z-index: 10;
            display: flex;
            flex-direction: column;
            justify-content: center;
            min-height: 0;
            flex: 1;
            padding: 24px 0;
        }

        .brand-heading {
            font-size: clamp(34px, 3.6vw, 58px);
            line-height: 1.12;
            letter-spacing: -0.055em;
            font-weight: 800;
        }

        /*
        |--------------------------------------------------------------------------
        | Food Banner
        |--------------------------------------------------------------------------
        */

        .food-image {
            position: relative;
            width: 100%;
            height: clamp(150px, 27vh, 290px);
            border-radius: 24px;
            overflow: hidden;
            background: #243C5E;
            border: 1px solid rgba(255, 255, 255, 0.15);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.18);
        }

        .food-image img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center;
            display: block;
            transition: transform 0.6s ease;
        }

        .food-image:hover img {
            transform: scale(1.05);
        }

        .food-image-overlay {
            position: absolute;
            inset: 0;

            background: linear-gradient(
                to top,
                rgba(7, 18, 34, 0.92),
                rgba(7, 18, 34, 0.15) 60%,
                transparent
            );
        }

        .feature-card {
            display: flex;
            align-items: center;
            gap: 12px;
            min-width: 0;
            padding: 12px;
            border-radius: 16px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            background: rgba(255, 255, 255, 0.045);
            transition: 0.25s ease;
        }

        .feature-card:hover {
            background: rgba(255, 255, 255, 0.09);
            transform: translateY(-2px);
        }

        /*
        |--------------------------------------------------------------------------
        | Authentication Panel
        |--------------------------------------------------------------------------
        */

        .auth-panel {
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;

            min-width: 0;
            min-height: 100vh;
            min-height: 100dvh;

            padding: 65px 40px;

            background: #F5F7FA;
        }

        .auth-topbar {
            position: absolute;
            top: 25px;
            right: 35px;
            left: 35px;
            display: flex;
            align-items: center;
            justify-content: flex-end;
        }

        .auth-card {
            position: relative;
            width: 100%;
            max-width: 480px;
            min-width: 0;
            background: #FFFFFF;
            border: 1px solid #E7E5E4;
            border-radius: 12px;
            padding: 28px;
        }

        .auth-content {
            animation: fadeUp 0.45s ease both;
        }

        .auth-footer {
            margin-top: 24px;
            text-align: center;
            font-size: 11px;
            color: #94A3B8;
        }

        /*
        |--------------------------------------------------------------------------
        | Form Label
        |--------------------------------------------------------------------------
        */

        .foodora-label,
        .auth-card form label:not([for="remember_me"]) {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: var(--navy-dark);
            margin-bottom: 8px;
        }

        /*
        |--------------------------------------------------------------------------
        | Form Input
        |--------------------------------------------------------------------------
        */

        .foodora-input,
        .auth-card input[type="email"],
        .auth-card input[type="password"],
        .auth-card input[type="text"],
        .auth-card input[type="tel"],
        .auth-card input[type="number"],
        .auth-card select {
            display: block;
            width: 100%;
            min-width: 0;
            min-height: 44px;
            padding: 10px 14px;
            border: 1px solid #A8A29E;
            border-radius: 10px;
            background: #FFFFFF;
            color: #1F2937;
            font-size: 14px;
            font-weight: 500;
            outline: none;
            transition: all 0.2s ease;
        }

        .auth-card .foodora-input {
            padding-left: 44px;
        }

        .foodora-input::placeholder,
        .auth-card input::placeholder {
            color: #94A3B8;
            font-weight: 400;
        }

        .foodora-input:hover,
        .auth-card input:hover {
            border-color: #94A3B8;
        }

        .foodora-input:focus,
        .auth-card input:focus,
        .auth-card select:focus {
            background: #FFFFFF;
            border-color: #36537D;
            box-shadow: 0 0 0 4px rgba(54, 83, 125, 0.09);
            outline: none;
        }

        .foodora-input-icon {
            position: absolute;
            top: 50%;
            left: 15px;
            transform: translateY(-50%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: #94A3B8;
            pointer-events: none;
        }

        .relative:focus-within > .foodora-input-icon {
            color: var(--navy);
        }

        /*
        |--------------------------------------------------------------------------
        | Password Input
        |--------------------------------------------------------------------------
        */

        .auth-card .foodora-password {
            padding-right: 48px;
        }

        .foodora-password-toggle {
            position: absolute;
            top: 50%;
            right: 10px;
            transform: translateY(-50%);
            width: 34px;
            height: 34px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: none;
            background: transparent;
            color: #94A3B8;
            border-radius: 9px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .foodora-password-toggle:hover {
            background: #EAF0F8;
            color: var(--navy-dark);
        }

        /*
        |--------------------------------------------------------------------------
        | Checkbox
        |--------------------------------------------------------------------------
        */

        .auth-card input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #162B4D;
            cursor: pointer;
            border-radius: 5px;
        }

        /*
        |--------------------------------------------------------------------------
        | Primary Button
        |--------------------------------------------------------------------------
        */

        .foodora-button,
        .auth-card button[type="submit"] {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 10px;

            height: 44px;
            padding: 0 20px;

            background: #0B1930;

            border: 1px solid transparent;
            border-radius: 10px;
            color: #FFFFFF;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;

            transition: all 0.2s ease;
        }

        .foodora-button:hover,
        .auth-card button[type="submit"]:hover {
            background: #34547C;
        }

        .foodora-button:active,
        .auth-card button[type="submit"]:active {
            transform: translateY(0);
        }

        .auth-card button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /*
        |--------------------------------------------------------------------------
        | Textarea
        |--------------------------------------------------------------------------
        */

        .foodora-textarea,
        .auth-card textarea {
            display: block;
            width: 100%;
            min-height: 100px;
            padding: 13px 15px;
            border: 1px solid #DCE3EB;
            border-radius: 13px;
            background: #F8FAFC;
            color: var(--navy-dark);
            font-size: 13px;
            font-weight: 500;
            line-height: 1.7;
            resize: vertical;
            outline: none;
            transition: all 0.2s ease;
        }

        .foodora-textarea::placeholder {
            color: #94A3B8;
        }

        .foodora-textarea:focus,
        .auth-card textarea:focus {
            border-color: var(--navy);
            background: #FFFFFF;
            box-shadow: 0 0 0 4px rgba(22, 43, 77, 0.08);
        }

        /*
        |--------------------------------------------------------------------------
        | Validation Error
        |--------------------------------------------------------------------------
        */

        .foodora-invalid {
            border-color: #EF4444 !important;
        }

        .foodora-invalid:focus {
            box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.08);
        }

        /*
        |--------------------------------------------------------------------------
        | Animation
        |--------------------------------------------------------------------------
        */

        @keyframes fadeUp {
            from {
                opacity: 0;
                transform: translateY(12px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Responsive Desktop
        |--------------------------------------------------------------------------
        */

        @media (min-width: 1024px) and (max-height: 780px) {

            .brand-panel {
                padding-top: 24px;
                padding-bottom: 24px;
            }

            .brand-content {
                padding: 18px 0;
            }

            .brand-heading {
                font-size: clamp(32px, 3.2vw, 48px);
            }

            .food-image {
                height: clamp(130px, 23vh, 210px);
            }

            .feature-card {
                padding: 10px;
            }

            .auth-panel {
                padding-top: 65px;
                padding-bottom: 28px;
            }
        }

        @media (min-width: 1024px) and (max-height: 650px) {

            .brand-panel {
                position: relative;
                height: auto;
                min-height: 100vh;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Responsive Tablet & Mobile
        |--------------------------------------------------------------------------
        */

        @media (max-width: 1023px) {

            .auth-layout {
                grid-template-columns: minmax(0, 1fr);
            }

            .brand-panel {
                display: none;
            }

            .auth-panel {
                padding: 80px 24px 35px;
            }

            .auth-topbar {
                top: 22px;
                left: 24px;
                right: 24px;
            }

            .auth-card {
                max-width: 480px;
            }
        }

        @media (max-width: 480px) {

            .auth-panel {
                padding: 70px 18px 25px;
            }

            .auth-card {
                padding: 25px 20px;
                border-radius: 22px;
            }

            .auth-topbar {
                top: 18px;
                left: 18px;
                right: 18px;
            }
        }

        @media (prefers-reduced-motion: reduce) {

            *,
            *::before,
            *::after {
                animation: none !important;
                transition: none !important;
                scroll-behavior: auto !important;
            }
        }

        /*
        |--------------------------------------------------------------------------
        | Scrollbar
        |--------------------------------------------------------------------------
        */

        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }

        ::-webkit-scrollbar-track {
            background: #F8FAFC;
        }

        ::-webkit-scrollbar-thumb {
            background: #CBD5E1;
            border-radius: 10px;
        }

        ::selection {
            background: #162B4D;
            color: #FFFFFF;
        }
    </style>
</head>

<body class="antialiased">

    <main class="auth-layout">

        <!-- ======================================== -->
        <!-- PANEL KIRI - BRANDING FOODORA            -->
        <!-- ======================================== -->

        <aside class="brand-panel text-white">

            <div class="brand-pattern"></div>
            <div class="brand-circle"></div>
            <div class="brand-circle-two"></div>
            <div class="brand-glow"></div>

            <!-- Logo Foodora -->
            <div class="relative z-10 shrink-0">

                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-3">

                    <div class="w-12 h-12 rounded-2xl bg-white
                                text-navy-900 flex items-center
                                justify-center shadow-lg">

                        <i data-lucide="utensils-crossed"
                           class="w-6 h-6"></i>

                    </div>

                    <div>

                        <h1 class="text-2xl font-extrabold
                                   tracking-tight leading-none">

                            Foodora<span class="text-navy-300">.</span>

                        </h1>

                        <p class="text-[10px] tracking-[0.2em]
                                  uppercase text-slate-300 mt-1.5">

                            Food Marketplace

                        </p>

                    </div>

                </a>

            </div>

            <!-- Konten Branding -->
            <div class="brand-content">

                <!-- Tagline -->
                <div class="inline-flex items-center gap-2
                            self-start rounded-full
                            border border-white/10 bg-white/5
                            px-3.5 py-2 mb-5">

                    <span class="relative flex h-2 w-2">

                        <span class="animate-ping absolute inline-flex
                                     h-full w-full rounded-full
                                     bg-blue-300 opacity-50">
                        </span>

                        <span class="relative inline-flex rounded-full
                                     h-2 w-2 bg-blue-300">
                        </span>

                    </span>

                    <span class="text-[10px] font-bold
                                 tracking-[0.15em] uppercase
                                 text-slate-200">

                        Discover. Order. Enjoy.

                    </span>

                </div>

                <!-- Judul Branding -->
                <h2 class="brand-heading">

                    Setiap rasa
                    <br>

                    punya cerita<span class="text-navy-300">.</span>

                </h2>

                <p class="text-sm xl:text-base leading-relaxed
                          text-slate-300 mt-4 max-w-md">

                    Temukan makanan favoritmu, jelajahi berbagai
                    cita rasa, dan dukung bisnis kuliner lokal
                    dalam satu platform.

                </p>

                <!-- Banner Makanan -->
                <div class="food-image mt-6">

                    <img
                        src="https://images.unsplash.com/photo-1546069901-ba9599a7e63c?auto=format&fit=crop&w=1200&q=85"
                        alt="Semangkuk makanan dengan berbagai sayuran segar"
                    >

                    <div class="food-image-overlay"></div>

                    <div class="absolute top-4 left-4">

                        <div class="inline-flex items-center gap-1.5
                                    bg-white/90 backdrop-blur-md
                                    text-navy-900 px-3 py-1.5
                                    rounded-full text-[10px] font-bold">

                            <i data-lucide="sparkles"
                               class="w-3.5 h-3.5"></i>

                            Pilihan Kuliner

                        </div>

                    </div>

                    <div class="absolute bottom-0 left-0 right-0 p-5">

                        <div class="flex items-center
                                    justify-between gap-3">

                            <div>

                                <p class="text-[10px] uppercase
                                          tracking-widest
                                          text-slate-200 mb-1">

                                    Good Food, Good Mood

                                </p>

                                <h3 class="text-lg font-extrabold">

                                    Nikmati setiap suapan.

                                </h3>

                            </div>

                            <div class="w-11 h-11 rounded-full
                                        bg-white/15 backdrop-blur-md
                                        border border-white/20
                                        flex items-center justify-center
                                        shrink-0">

                                <i data-lucide="heart"
                                   class="w-5 h-5"></i>

                            </div>

                        </div>

                    </div>

                </div>

                <!-- Keunggulan Foodora -->
                <div class="grid grid-cols-2 gap-3 mt-4">

                    <div class="feature-card">

                        <div class="w-10 h-10 rounded-xl
                                    bg-white/10 flex items-center
                                    justify-center shrink-0">

                            <i data-lucide="shield-check"
                               class="w-5 h-5"></i>

                        </div>

                        <div class="min-w-0">

                            <p class="text-xs font-bold">

                                Transaksi Aman

                            </p>

                            <p class="text-[10px] text-slate-400 mt-1">

                                Belanja lebih nyaman

                            </p>

                        </div>

                    </div>

                    <div class="feature-card">

                        <div class="w-10 h-10 rounded-xl
                                    bg-white/10 flex items-center
                                    justify-center shrink-0">

                            <i data-lucide="store"
                               class="w-5 h-5"></i>

                        </div>

                        <div class="min-w-0">

                            <p class="text-xs font-bold">

                                Kuliner Lokal

                            </p>

                            <p class="text-[10px] text-slate-400 mt-1">

                                Dukung bisnis lokal

                            </p>

                        </div>

                    </div>

                </div>

            </div>

            <!-- Footer Branding -->
            <div class="relative z-10 flex items-center
                        justify-between gap-3 pt-4
                        border-t border-white/10 shrink-0">

                <p class="text-[10px] text-slate-400">

                    &copy; {{ date('Y') }} Foodora Market.

                </p>

                <span class="text-[9px] text-slate-400
                             uppercase tracking-widest">

                    Made for food lovers

                </span>

            </div>

        </aside>

        <!-- ======================================== -->
        <!-- PANEL KANAN - AUTHENTICATION             -->
        <!-- ======================================== -->

        <section class="auth-panel">

            <!-- Tombol Kembali -->
            <div class="auth-topbar">

                <a href="{{ url('/') }}"
                   class="inline-flex items-center gap-2
                          px-4 py-2.5 bg-white
                          border border-slate-200
                          rounded-xl text-xs font-bold
                          text-navy-700 hover:text-navy-900
                          hover:border-navy-300
                          shadow-sm transition">

                    <i data-lucide="arrow-left"
                       class="w-4 h-4"></i>

                    Kembali ke Beranda

                </a>

            </div>

            <div class="w-full max-w-[480px] auth-content">

                <!-- Logo Mobile -->
                <div class="lg:hidden mb-7">

                    <a href="{{ url('/') }}"
                       class="inline-flex items-center gap-3">

                        <div class="w-12 h-12 rounded-2xl
                                    bg-navy-900 text-white
                                    flex items-center justify-center
                                    shadow-lg">

                            <i data-lucide="utensils-crossed"
                               class="w-6 h-6"></i>

                        </div>

                        <div>

                            <h2 class="text-2xl font-extrabold
                                       text-navy-900 tracking-tight">

                                Foodora<span class="text-navy-400">.</span>

                            </h2>

                            <p class="text-[9px] text-slate-500
                                      uppercase tracking-widest">

                                Food Marketplace

                            </p>

                        </div>

                    </a>

                </div>

                <!-- Authentication Card -->
                <div class="auth-card">

                    <!-- Isi halaman Login / Register / Reset Password -->
                    {{ $slot }}

                </div>

                <!-- Footer Authentication -->
                <div class="auth-footer">

                    <div class="flex items-center justify-center
                                gap-1.5 mb-2">

                        <i data-lucide="shield-check"
                           class="w-4 h-4 text-navy-500"></i>

                        <span>

                            Akses akun Foodora Market

                        </span>

                    </div>

                    <p>

                        &copy; {{ date('Y') }} Foodora Market.
                        All rights reserved.

                    </p>

                </div>

            </div>

        </section>

    </main>

    <!-- Inisialisasi Lucide Icons -->
    <script>
        document.addEventListener('DOMContentLoaded', function () {

            if (window.lucide) {
                window.lucide.createIcons();
            }

        });
    </script>

</body>

</html>