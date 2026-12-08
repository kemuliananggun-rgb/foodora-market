@php

    $isSupport = $activeConversation
        && $activeConversation->type === 'admin_support';

    $activeName = '';

    if ($activeConversation) {

        if ($mode === 'customer') {

            $activeName = $isSupport
                ? 'Foodora Support'
                : ($activeConversation->shop?->name ?? 'Toko');

        } else {

            $activeName = $activeConversation->user?->name
                ?? 'Pengguna';
        }
    }

    $showAssistant = $mode === 'customer' && $isSupport;

@endphp

<style>

    .fd-chat {
        --navy: #0B1930;
        --navy-light: #34547C;
        --blue: #34547C;
        --blue-dark: #0B1930;
        --muted: #57534E;
        --border: #E7E5E4;
        --background: #F5F7FA;

        color: #1F2937;
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .fd-chat * {
        box-sizing: border-box;
    }

    .fd-chat [hidden] {
        display: none !important;
    }

    .fd-container {
        max-width: 1200px;
        margin: auto;
        padding: 24px 16px 80px;
    }

    .fd-page-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        flex-wrap: wrap;
        gap: 15px;
        margin-bottom: 22px;
    }

    .fd-eyebrow {
        color: var(--blue);
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 2px;
        text-transform: uppercase;
        margin-bottom: 7px;
    }

    .fd-title {
        font-size: 27px;
        font-weight: 800;
        letter-spacing: -.8px;
    }

    .fd-description {
        font-size: 13px;
        color: var(--muted);
        margin-top: 6px;
    }

    .fd-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        padding: 12px 18px;
        background: var(--navy);
        color: white;
        border-radius: 12px;
        font-size: 12px;
        font-weight: 700;
        text-decoration: none;
        transition: .2s;
    }

    .fd-button:hover {
        background: var(--blue);
    }

    .fd-workspace {
        display: grid;
        grid-template-columns: 330px minmax(0, 1fr);
        height: 650px;
        background: white;
        border: 1px solid #E7E5E4;
        border-radius: 12px;
        overflow: hidden;
    }

    .fd-sidebar {
        display: flex;
        flex-direction: column;
        min-height: 0;
        background: white;
        border-right: 1px solid var(--border);
    }

    .fd-sidebar-header {
        padding: 23px;
        background: var(--navy);
        color: white;
    }

    .fd-brand {
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .fd-brand-icon {
        display: grid;
        place-items: center;
        width: 45px;
        height: 45px;
        background: rgba(255, 255, 255, .12);
        border-radius: 14px;
    }

    .fd-brand-icon svg {
        width: 24px;
        height: 24px;
    }

    .fd-brand h2 {
        font-size: 16px;
        font-weight: 800;
    }

    .fd-brand p {
        font-size: 11px;
        color: #b7c7df;
        margin-top: 4px;
    }

    .fd-search-area {
        padding: 18px 15px 12px;
    }

    .fd-search {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 13px;
        border-radius: 12px;
        background: #f1f5f9;
        border: 1px solid #e2e8f0;
    }

    .fd-search svg {
        width: 17px;
        height: 17px;
        color: #94a3b8;
        flex-shrink: 0;
    }

    .fd-search input {
        width: 100%;
        background: transparent;
        border: 0;
        outline: none;
        box-shadow: none;
        padding: 0;
        font-size: 12px;
    }

    .fd-list-title {
        padding: 5px 18px 12px;
        color: #8493a9;
        font-size: 10px;
        font-weight: 800;
        letter-spacing: 1px;
        text-transform: uppercase;
    }

    .fd-conversations {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 0 10px 15px;
    }

    .fd-conversation {
        display: flex;
        align-items: center;
        gap: 11px;
        padding: 14px 12px;
        border: 1px solid transparent;
        border-radius: 15px;
        margin-bottom: 5px;
        text-decoration: none;
        color: var(--navy);
        transition: .2s;
    }

    .fd-conversation:hover {
        background: #f4f7fc;
    }

    .fd-conversation.active {
        background: #e8f0ff;
        border-color: #dbe6ff;
    }

    .fd-avatar {
        display: grid;
        place-items: center;
        width: 44px;
        height: 44px;
        flex-shrink: 0;
        background: #e0e9f8;
        color: var(--navy);
        border-radius: 14px;
        font-size: 16px;
        font-weight: 800;
    }

    .fd-avatar.support {
        background: var(--navy);
        color: white;
    }

    .fd-conversation-info {
        min-width: 0;
        flex: 1;
    }

    .fd-conversation-top,
    .fd-conversation-bottom {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
    }

    .fd-conversation-bottom {
        margin-top: 5px;
    }

    .fd-conversation-name {
        font-size: 12px;
        font-weight: 800;
        overflow: hidden;
        white-space: nowrap;
        text-overflow: ellipsis;
    }

    .fd-conversation-time {
        font-size: 10px;
        color: #94a3b8;
        flex-shrink: 0;
    }

    .fd-preview {
        color: #718096;
        font-size: 11px;
        overflow: hidden;
        text-overflow: ellipsis;
        white-space: nowrap;
        flex: 1;
    }

    .fd-unread {
        display: grid;
        place-items: center;
        min-width: 20px;
        height: 20px;
        padding: 0 5px;
        background: var(--blue);
        color: white;
        border-radius: 20px;
        font-size: 10px;
        font-weight: 800;
    }

    .fd-sidebar-footer {
        padding: 15px;
        text-align: center;
        border-top: 1px solid var(--border);
        font-size: 10px;
        color: #94a3b8;
    }

    .fd-main {
        display: flex;
        flex-direction: column;
        min-width: 0;
        min-height: 0;
        background: var(--background);
    }

    .fd-chat-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        padding: 18px 23px;
        background: white;
        border-bottom: 1px solid var(--border);
    }

    .fd-person {
        display: flex;
        align-items: center;
        gap: 12px;
        min-width: 0;
    }

    .fd-person-name {
        font-size: 16px;
        font-weight: 800;
    }

    .fd-person-subtitle {
        font-size: 11px;
        color: var(--muted);
        margin-top: 4px;
    }

    .fd-connection {
        display: flex;
        align-items: center;
        gap: 6px;
        color: var(--blue);
        font-size: 10px;
        font-weight: 700;
        margin-top: 5px;
    }

    .fd-connection.offline {
        color: #dc2626;
    }

    .fd-dot {
        width: 7px;
        height: 7px;
        border-radius: 50%;
        background: currentColor;
    }

    .fd-store-link {
        padding: 9px 12px;
        border: 1px solid var(--border);
        border-radius: 10px;
        color: var(--navy);
        font-size: 11px;
        font-weight: 700;
        text-decoration: none;
    }

    .fd-assistant-info {
        display: flex;
        align-items: center;
        gap: 10px;
        padding: 11px 20px;
        background: #eaf2ff;
        border-bottom: 1px solid #dbeafe;
        color: #1e40af;
        font-size: 11px;
        line-height: 1.6;
    }

    .fd-assistant-info svg {
        width: 19px;
        height: 19px;
        flex-shrink: 0;
    }

    .fd-messages {
        flex: 1;
        min-height: 0;
        overflow-y: auto;
        padding: 23px;
        background-color: #f4f7fc;
        background-image: radial-gradient(
            #dce5f1 .65px,
            transparent .65px
        );
        background-size: 20px 20px;
    }

    .fd-message-row {
        display: flex;
        align-items: flex-end;
        gap: 9px;
        margin-bottom: 16px;
    }

    .fd-message-row.mine {
        justify-content: flex-end;
    }

    .fd-small-avatar {
        display: grid;
        place-items: center;
        width: 30px;
        height: 30px;
        flex-shrink: 0;
        background: #dbeafe;
        color: #1d4ed8;
        border-radius: 10px;
        font-size: 11px;
        font-weight: 800;
    }

    .fd-small-avatar.bot {
        background: var(--blue);
        color: white;
    }

    .fd-bubble {
        max-width: 78%;
        padding: 12px 15px 9px;
        background: white;
        border: 1px solid #e2e8f0;
        border-radius: 18px 18px 18px 5px;
        color: var(--navy);
        box-shadow: 0 3px 8px rgba(15, 29, 53, .04);
    }

    .fd-message-row.mine .fd-bubble {
        background: var(--navy);
        color: white;
        border-color: var(--navy);
        border-radius: 18px 18px 5px 18px;
    }

    .fd-message-row.bot-message .fd-bubble {
        border-color: #dbeafe;
    }

    .fd-sender {
        color: var(--blue);
        font-size: 10px;
        font-weight: 800;
        margin-bottom: 5px;
    }

    .fd-bot-badge {
        display: inline-block;
        margin-left: 6px;
        padding: 2px 6px;
        border-radius: 5px;
        background: #dbeafe;
        color: #1d4ed8;
        font-size: 9px;
        font-weight: 800;
    }

    .fd-message-text {
        font-size: 13px;
        line-height: 1.75;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
    }

    .fd-message-meta {
        display: flex;
        justify-content: flex-end;
        align-items: center;
        gap: 5px;
        font-size: 10px;
        color: #94a3b8;
        margin-top: 7px;
    }

    .fd-message-row.mine .fd-message-meta {
        color: #b8c9e1;
    }

    .fd-read {
        color: #60a5fa;
        font-weight: 800;
    }

    .fd-date {
        display: flex;
        justify-content: center;
        margin: 8px 0 22px;
    }

    .fd-date span {
        background: #e7edf6;
        color: #718096;
        padding: 6px 13px;
        border-radius: 30px;
        font-size: 10px;
        font-weight: 700;
    }

    .fd-empty {
        min-height: 180px;
        height: 100%;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        text-align: center;
        padding: 25px;
    }

    .fd-empty-icon {
        width: 70px;
        height: 70px;
        display: grid;
        place-items: center;
        border-radius: 22px;
        background: #e0eaff;
        color: var(--blue);
        font-size: 30px;
        margin-bottom: 17px;
    }

    .fd-empty h3 {
        font-size: 16px;
        font-weight: 800;
    }

    .fd-empty p {
        color: var(--muted);
        font-size: 12px;
        line-height: 1.8;
        max-width: 340px;
        margin-top: 8px;
    }

    .fd-empty-list {
        padding: 30px 15px;
        text-align: center;
        color: var(--muted);
        font-size: 12px;
    }

    .fd-quick-actions {
        display: flex;
        gap: 7px;
        padding: 12px 20px;
        overflow-x: auto;
        background: white;
        border-top: 1px solid var(--border);
    }

    .fd-quick-button {
        white-space: nowrap;
        padding: 8px 12px;
        border: 1px solid #bfdbfe;
        border-radius: 20px;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: 11px;
        font-weight: 700;
        cursor: pointer;
        transition: .2s;
    }

    .fd-quick-button:hover {
        background: var(--blue);
        color: white;
        border-color: var(--blue);
    }

    .fd-quick-button:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .fd-quick-button.human {
        background: var(--navy);
        border-color: var(--navy);
        color: white;
    }

    .fd-composer {
        padding: 15px 20px;
        background: white;
        border-top: 1px solid var(--border);
    }

    .fd-compose-row {
        display: flex;
        align-items: flex-end;
        gap: 12px;
    }

    .fd-input-wrap {
        flex: 1;
        min-width: 0;
        background: #f4f7fc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 12px 15px;
    }

    .fd-input-wrap:focus-within {
        border-color: var(--blue);
        box-shadow: 0 0 0 3px rgba(37, 99, 235, .08);
    }

    .fd-input-wrap textarea {
        width: 100%;
        display: block;
        border: 0;
        background: transparent;
        outline: none;
        box-shadow: none;
        resize: none;
        color: var(--navy);
        font-size: 13px;
        line-height: 22px;
        min-height: 24px;
        max-height: 110px;
        padding: 0;
    }

    .fd-input-wrap textarea:focus {
        outline: none;
        box-shadow: none;
    }

    .fd-input-wrap textarea::placeholder {
        color: #94a3b8;
    }

    .fd-send {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        min-height: 49px;
        padding: 0 20px;
        border: 0;
        border-radius: 13px;
        background: var(--blue);
        color: white;
        font-size: 12px;
        font-weight: 800;
        cursor: pointer;
        transition: .2s;
    }

    .fd-send:hover {
        background: var(--blue-dark);
    }

    .fd-send:disabled {
        opacity: .5;
        cursor: not-allowed;
    }

    .fd-send svg {
        width: 18px;
        height: 18px;
    }

    .fd-compose-footer {
        display: flex;
        justify-content: space-between;
        gap: 10px;
        margin-top: 8px;
        color: #94a3b8;
        font-size: 10px;
    }

    .fd-error {
        padding: 10px 13px;
        margin-bottom: 10px;
        background: #fff1f2;
        color: #be123c;
        border: 1px solid #fecdd3;
        border-radius: 10px;
        font-size: 12px;
    }

    .fd-chat ::-webkit-scrollbar {
        width: 5px;
        height: 5px;
    }

    .fd-chat ::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 10px;
    }

    @media (max-width: 900px) {

        .fd-workspace {
            grid-template-columns: 270px minmax(0, 1fr);
        }

        .fd-container {
            padding: 20px 15px 100px;
        }

        .fd-messages {
            padding: 18px;
        }
    }

    @media (max-width: 640px) {

        .fd-title {
            font-size: 22px;
        }

        .fd-workspace {
            display: flex;
            flex-direction: column;
            height: auto;
            border-radius: 18px;
        }

        .fd-sidebar {
            max-height: 280px;
            border-right: 0;
            border-bottom: 1px solid var(--border);
        }

        .fd-sidebar-header {
            padding: 15px;
        }

        .fd-sidebar-footer {
            display: none;
        }

        .fd-main {
            height: 600px;
        }

        .fd-chat-header {
            padding: 15px;
        }

        .fd-bubble {
            max-width: 85%;
        }

        .fd-composer {
            padding: 12px;
        }

        .fd-send {
            padding: 0 16px;
        }

        .fd-send-label {
            display: none;
        }

        .fd-compose-hint {
            display: none;
        }
    }

</style>

<div class="fd-chat">

    <div class="fd-container">

        <!-- Judul Halaman -->

        <div class="fd-page-header">

            <div>

                <div class="fd-eyebrow">
                    Foodora Communication
                </div>

                <h1 class="fd-title">
                    {{ $pageTitle }}
                </h1>

                <p class="fd-description">
                    {{ $pageDescription }}
                </p>

            </div>

            @if ($mode === 'vendor')

                <a href="{{ route('chats.admin-support') }}"
                   class="fd-button">

                    Hubungi Admin

                </a>

            @else

                <a href="{{ route('dashboard') }}"
                   class="fd-button">

                    ← Kembali ke Dashboard

                </a>

            @endif

        </div>

        <!-- Workspace -->

        <div class="fd-workspace">

            <!-- Sidebar -->

            <aside class="fd-sidebar">

                <div class="fd-sidebar-header">

                    <div class="fd-brand">

                        <div class="fd-brand-icon">

                            <svg fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <path
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    d="M21 12a9 9 0 01-9 9 9 9 0 01-4-.9L3 22l1.9-5A9 9 0 1121 12z"
                                />

                            </svg>

                        </div>

                        <div>

                            <h2>Foodora Messages</h2>

                            <p>Ruang komunikasi Foodora</p>

                        </div>

                    </div>

                </div>

                <!-- Pencarian -->

                <div class="fd-search-area">

                    <div class="fd-search">

                        <svg fill="none"
                             stroke="currentColor"
                             viewBox="0 0 24 24">

                            <circle
                                cx="11"
                                cy="11"
                                r="7"
                                stroke-width="1.8"
                            />

                            <path
                                d="M20 20l-4-4"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />

                        </svg>

                        <input
                            type="search"
                            id="fd-search-input"
                            placeholder="Cari percakapan..."
                            aria-label="Cari percakapan"
                            autocomplete="off"
                        >

                    </div>

                </div>

                <div class="fd-list-title">
                    Semua Percakapan
                </div>

                <div id="fd-conversations"
                     class="fd-conversations">

                    <div class="fd-empty-list">
                        Memuat percakapan...
                    </div>

                </div>

                <div class="fd-sidebar-footer">

                    Foodora Market · Pusat Komunikasi

                </div>

            </aside>

            <!-- Ruang Chat -->

            <section class="fd-main">

                @if ($activeConversation)

                    <!-- Header Chat -->

                    <div class="fd-chat-header">

                        <div class="fd-person">

                            <div class="fd-avatar support">

                                {{ strtoupper(mb_substr($activeName, 0, 1)) }}

                            </div>

                            <div>

                                <div class="fd-person-name">

                                    {{ $activeName }}

                                </div>

                                <div class="fd-person-subtitle">

                                    @if ($showAssistant)

                                        Asisten otomatis & Admin Foodora

                                    @elseif ($mode === 'vendor')

                                        Pelanggan Foodora Market

                                    @elseif ($mode === 'admin')

                                        Pengguna Foodora Market

                                    @else

                                        Penjual Foodora Market

                                    @endif

                                </div>

                                <div id="fd-connection"
                                     class="fd-connection"
                                     role="status">

                                    <span class="fd-dot"></span>

                                    <span id="fd-connection-text">

                                        Menghubungkan...

                                    </span>

                                </div>

                            </div>

                        </div>

                        @if (
                            $mode === 'customer'
                            && !$isSupport
                            && $activeConversation->shop
                        )

                            <a href="{{ route('shops.show', $activeConversation->shop->slug) }}"
                               class="fd-store-link">

                                Lihat Toko

                            </a>

                        @endif

                    </div>

                    <!-- Informasi Chatbot -->

                    @if ($showAssistant)

                        <div class="fd-assistant-info">

                            <svg fill="none"
                                 stroke="currentColor"
                                 viewBox="0 0 24 24">

                                <rect
                                    x="4"
                                    y="7"
                                    width="16"
                                    height="13"
                                    rx="3"
                                    stroke-width="1.7"
                                />

                                <path
                                    d="M12 3v4M9 12h.01M15 12h.01M9 16h6"
                                    stroke-width="1.7"
                                    stroke-linecap="round"
                                />

                            </svg>

                            <span id="fd-assistant-status">

                                Foodora Assistant tersedia untuk
                                membantu pertanyaan umum secara otomatis.

                            </span>

                        </div>

                    @endif

                    <!-- Daftar Pesan -->

                    <div id="fd-messages"
                         class="fd-messages">

                        <div class="fd-empty">

                            <div class="fd-empty-icon">
                                ...
                            </div>

                            <h3>Memuat pesan...</h3>

                            <p>
                                Percakapan sedang disiapkan.
                            </p>

                        </div>

                    </div>

                    <!-- Tombol Pertanyaan Cepat -->

                    @if ($showAssistant)

                        <div id="fd-quick-actions"
                             class="fd-quick-actions">

                            <button
                                type="button"
                                class="fd-quick-button"
                                data-question="Bagaimana cara menjadi vendor?"
                            >
                                Menjadi Vendor
                            </button>

                            <button
                                type="button"
                                class="fd-quick-button"
                                data-question="Bagaimana cara melakukan pemesanan?"
                            >
                                Cara Pesan
                            </button>

                            <button
                                type="button"
                                class="fd-quick-button"
                                data-question="Bagaimana cara pembayaran?"
                            >
                                Pembayaran
                            </button>

                            <button
                                type="button"
                                class="fd-quick-button"
                                data-question="Bagaimana cara mengecek pengiriman?"
                            >
                                Pengiriman
                            </button>

                            <button
                                type="button"
                                class="fd-quick-button human"
                                data-question="Hubungi admin"
                            >
                                Hubungi Admin
                            </button>

                        </div>

                    @endif

                    <!-- Form Kirim Pesan -->

                    <form
                        id="fd-chat-form"
                        class="fd-composer"
                        action="{{ route('chats.send', $activeConversation) }}"
                        method="POST"
                    >

                        @csrf

                        <div
                            id="fd-error"
                            class="fd-error"
                            role="alert"
                            hidden
                        ></div>

                        <div class="fd-compose-row">

                            <div class="fd-input-wrap">

                                <textarea
                                    id="fd-message-input"
                                    name="body"
                                    rows="1"
                                    maxlength="2000"
                                    required
                                    aria-label="Tulis pesan"
                                    placeholder="Tulis pesan kamu di sini..."
                                ></textarea>

                            </div>

                            <button
                                type="submit"
                                id="fd-send-button"
                                class="fd-send"
                                disabled
                            >

                                <span
                                    id="fd-send-label"
                                    class="fd-send-label"
                                >
                                    Kirim
                                </span>

                                <svg fill="none"
                                     stroke="currentColor"
                                     viewBox="0 0 24 24">

                                    <path
                                        stroke-width="1.8"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        d="M22 2L7 17M22 2l-7 20-4-9-9-4 20-7z"
                                    />

                                </svg>

                            </button>

                        </div>

                        <div class="fd-compose-footer">

                            <span class="fd-compose-hint">

                                Enter untuk kirim · Shift + Enter untuk baris baru

                            </span>

                            <span id="fd-character-count">

                                0 / 2000

                            </span>

                        </div>

                    </form>

                @else

                    <div class="fd-empty">

                        <div class="fd-empty-icon">
                            ...
                        </div>

                        <h3>Belum ada percakapan</h3>

                        <p>

                            Percakapan baru akan muncul otomatis
                            ketika pengguna menghubungimu.

                        </p>

                    </div>

                @endif

            </section>

        </div>

    </div>

</div>

<script>

(function () {

    'use strict';

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi
    |--------------------------------------------------------------------------
    */

    const config = {

        mode: @json($mode),

        currentUserId: @json((int) Auth::id()),

        activeId: @json($activeConversation?->id),

        isSupport: @json($isSupport),

        showAssistant: @json($showAssistant),

        csrfToken: @json(csrf_token()),

        conversationsUrl: @json(
            route('chats.conversations', [
                'mode' => $mode
            ])
        ),

        messagesUrl: @json(
            $activeConversation
                ? route('chats.messages', $activeConversation)
                : null
        ),

        sendUrl: @json(
            $activeConversation
                ? route('chats.send', $activeConversation)
                : null
        ),

        pollingInterval: 2000
    };

    /*
    |--------------------------------------------------------------------------
    | Elemen HTML
    |--------------------------------------------------------------------------
    */

    const conversationBox =
        document.getElementById('fd-conversations');

    const searchInput =
        document.getElementById('fd-search-input');

    const messagesBox =
        document.getElementById('fd-messages');

    const form =
        document.getElementById('fd-chat-form');

    const input =
        document.getElementById('fd-message-input');

    const sendButton =
        document.getElementById('fd-send-button');

    const sendLabel =
        document.getElementById('fd-send-label');

    const errorBox =
        document.getElementById('fd-error');

    const characterCount =
        document.getElementById('fd-character-count');

    const connection =
        document.getElementById('fd-connection');

    const connectionText =
        document.getElementById('fd-connection-text');

    const assistantStatus =
        document.getElementById('fd-assistant-status');

    const quickActions =
        document.getElementById('fd-quick-actions');

    const quickButtons =
        document.querySelectorAll('.fd-quick-button');

    let conversations = [];

    let messages = [];

    let lastMessageSignature = null;

    let lastConversationSignature = null;

    let isSending = false;

    let isPolling = false;

    let isLoadingMessages = false;

    let isLoadingConversations = false;

    let firstLoad = true;

    let humanMode = false;

    /*
    |--------------------------------------------------------------------------
    | Membuat Elemen HTML dengan Aman
    |--------------------------------------------------------------------------
    */

    function createElement(tag, className, text) {

        const element = document.createElement(tag);

        if (className) {

            element.className = className;
        }

        if (text !== undefined && text !== null) {

            element.textContent = String(text);
        }

        return element;
    }

    function getInitial(name) {

        return String(name || 'U')
            .trim()
            .charAt(0)
            .toUpperCase() || 'U';
    }

    /*
    |--------------------------------------------------------------------------
    | Status Koneksi
    |--------------------------------------------------------------------------
    */

    function setConnection(connected, message = null) {

        if (!connection || !connectionText) {
            return;
        }

        connection.classList.toggle(
            'offline',
            !connected
        );

        connectionText.textContent = message || (
            connected
                ? 'Terhubung ke server'
                : 'Koneksi terputus · Mencoba kembali'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Mode Bantuan Admin
    |--------------------------------------------------------------------------
    */

    function updateHumanMode(value) {

        humanMode = Boolean(value);

        if (!assistantStatus) {
            return;
        }

        if (humanMode) {

            assistantStatus.textContent =
                'Mode bantuan admin manusia. Balasan otomatis dihentikan. Admin akan membalas ketika tersedia.';

            if (quickActions) {

                quickActions.hidden = true;
            }

        } else {

            assistantStatus.textContent =
                'Foodora Assistant tersedia untuk membantu pertanyaan umum secara otomatis.';

            if (quickActions) {

                quickActions.hidden = false;
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Notifikasi Error
    |--------------------------------------------------------------------------
    */

    function showError(message) {

        if (!errorBox) {
            return;
        }

        errorBox.textContent = message;

        errorBox.hidden = false;
    }

    function clearError() {

        if (!errorBox) {
            return;
        }

        errorBox.textContent = '';

        errorBox.hidden = true;
    }

    /*
    |--------------------------------------------------------------------------
    | Request JSON
    |--------------------------------------------------------------------------
    */

    async function requestJson(url, options = {}) {

        const controller = new AbortController();

        const timeout = setTimeout(() => {

            controller.abort();

        }, 15000);

        try {

            const response = await fetch(url, {

                ...options,

                credentials: 'same-origin',

                cache: 'no-store',

                signal: controller.signal,

                headers: {

                    'Accept': 'application/json',

                    'X-Requested-With': 'XMLHttpRequest',

                    'X-CSRF-TOKEN': config.csrfToken,

                    ...(options.headers || {})
                }
            });

            if (response.status === 419) {

                throw new Error(
                    'Sesi telah berakhir. Silakan muat ulang halaman.'
                );
            }

            if (response.status === 401) {

                throw new Error(
                    'Silakan login kembali.'
                );
            }

            if (response.status === 403) {

                throw new Error(
                    'Kamu tidak memiliki akses ke percakapan ini.'
                );
            }

            if (response.status === 429) {

                throw new Error(
                    'Terlalu banyak permintaan. Silakan coba kembali.'
                );
            }

            const contentType =
                response.headers.get('content-type') || '';

            if (!contentType.includes('application/json')) {

                throw new Error(
                    'Respons server tidak sesuai. Periksa sesi login.'
                );
            }

            const data = await response.json();

            if (!response.ok) {

                throw new Error(

                    data.errors?.body?.[0]

                    || (
                        response.status >= 500
                            ? 'Server mengalami kendala. Silakan coba kembali.'
                            : data.message
                    )

                    || 'Terjadi kesalahan pada server.'
                );
            }

            return data;

        } finally {

            clearTimeout(timeout);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Daftar Percakapan
    |--------------------------------------------------------------------------
    */

    function renderConversations() {

        const keyword = (
            searchInput?.value || ''
        ).trim().toLowerCase();

        const filtered = conversations.filter(item => {

            return String(item.name || '')
                .toLowerCase()
                .includes(keyword)

                || String(item.last_message || '')
                    .toLowerCase()
                    .includes(keyword);
        });

        const fragment =
            document.createDocumentFragment();

        if (!filtered.length) {

            fragment.appendChild(
                createElement(
                    'div',
                    'fd-empty-list',
                    keyword
                        ? 'Percakapan tidak ditemukan.'
                        : 'Belum ada percakapan.'
                )
            );
        }

        filtered.forEach(item => {

            const isActive =
                Number(item.id) === Number(config.activeId);

            const link = createElement(
                'a',
                'fd-conversation' + (
                    isActive ? ' active' : ''
                )
            );

            link.href = item.url;

            const avatar = createElement(
                'div',
                'fd-avatar' + (
                    item.type === 'admin_support'
                        ? ' support'
                        : ''
                ),
                getInitial(item.name)
            );

            const info = createElement(
                'div',
                'fd-conversation-info'
            );

            const top = createElement(
                'div',
                'fd-conversation-top'
            );

            top.appendChild(
                createElement(
                    'span',
                    'fd-conversation-name',
                    item.name
                )
            );

            top.appendChild(
                createElement(
                    'span',
                    'fd-conversation-time',
                    item.time
                )
            );

            const bottom = createElement(
                'div',
                'fd-conversation-bottom'
            );

            bottom.appendChild(
                createElement(
                    'span',
                    'fd-preview',
                    item.last_message
                )
            );

            if (Number(item.unread_count) > 0) {

                bottom.appendChild(
                    createElement(
                        'span',
                        'fd-unread',
                        Number(item.unread_count) > 99
                            ? '99+'
                            : item.unread_count
                    )
                );
            }

            info.appendChild(top);

            info.appendChild(bottom);

            link.appendChild(avatar);

            link.appendChild(info);

            fragment.appendChild(link);
        });

        const oldScroll =
            conversationBox.scrollTop;

        conversationBox.replaceChildren(fragment);

        conversationBox.scrollTop = oldScroll;
    }

    /*
    |--------------------------------------------------------------------------
    | Ambil Daftar Percakapan
    |--------------------------------------------------------------------------
    */

    async function loadConversations() {

        if (isLoadingConversations) {
            return;
        }

        isLoadingConversations = true;

        try {

            const data = await requestJson(
                config.conversationsUrl
            );

            const incoming = Array.isArray(
                data.conversations
            ) ? data.conversations : [];

            const signature =
                JSON.stringify(incoming);

            if (
                signature !== lastConversationSignature
            ) {

                conversations = incoming;

                lastConversationSignature = signature;

                renderConversations();
            }

        } catch (error) {

            if (lastConversationSignature === null) {

                conversationBox.replaceChildren(

                    createElement(
                        'div',
                        'fd-empty-list',
                        'Gagal memuat percakapan. Mencoba kembali...'
                    )
                );
            }

            console.error(error);

        } finally {

            isLoadingConversations = false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Scroll Pesan
    |--------------------------------------------------------------------------
    */

    function scrollToBottom() {

        if (messagesBox) {

            messagesBox.scrollTop =
                messagesBox.scrollHeight;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Tampilan Pesan Kosong
    |--------------------------------------------------------------------------
    */

    function renderEmptyMessages() {

        const empty = createElement(
            'div',
            'fd-empty'
        );

        empty.appendChild(
            createElement(
                'div',
                'fd-empty-icon',
                config.showAssistant ? '✦' : '...'
            )
        );

        empty.appendChild(
            createElement(
                'h3',
                '',
                config.showAssistant
                    ? 'Halo! Selamat datang di Foodora.'
                    : 'Mulai percakapan'
            )
        );

        empty.appendChild(
            createElement(
                'p',
                '',
                config.showAssistant
                    ? 'Saya Foodora Assistant. Silakan ketik pertanyaan atau pilih bantuan cepat di bawah.'
                    : 'Belum ada pesan. Tulis pesan untuk memulai percakapan.'
            )
        );

        messagesBox.replaceChildren(empty);
    }

    /*
    |--------------------------------------------------------------------------
    | Render Pesan Pengguna, Admin dan Bot
    |--------------------------------------------------------------------------
    */

    function renderMessages(
        items,
        forceScroll = false
    ) {

        if (!messagesBox) {
            return;
        }

        const signature =
            JSON.stringify(items);

        if (
            signature === lastMessageSignature
            && !forceScroll
        ) {
            return;
        }

        lastMessageSignature = signature;

        const previousScroll =
            messagesBox.scrollTop;

        const nearBottom = (

            messagesBox.scrollHeight

            - messagesBox.scrollTop

            - messagesBox.clientHeight

        ) < 100;

        if (!items.length) {

            renderEmptyMessages();

            firstLoad = false;

            return;
        }

        const fragment =
            document.createDocumentFragment();

        let previousDate = null;

        items.forEach(message => {

            const isBot =
                Boolean(message.is_bot);

            /*
            | Bot selalu tampil sebagai pesan masuk,
            | meskipun sender_id memakai pemilik chat.
            */

            const isMe = !isBot

                && Number(message.sender_id)

                === Number(config.currentUserId);

            /*
            | Pemisah tanggal
            */

            if (
                message.date
                && message.date !== previousDate
            ) {

                const date = createElement(
                    'div',
                    'fd-date'
                );

                date.appendChild(
                    createElement(
                        'span',
                        '',
                        message.date
                    )
                );

                fragment.appendChild(date);

                previousDate = message.date;
            }

            /*
            | Baris pesan
            */

            const row = createElement(
                'div',
                'fd-message-row'

                + (isMe ? ' mine' : '')

                + (isBot ? ' bot-message' : '')
            );

            if (!isMe) {

                row.appendChild(
                    createElement(
                        'div',
                        'fd-small-avatar' + (
                            isBot ? ' bot' : ''
                        ),
                        isBot
                            ? '✦'
                            : getInitial(message.sender)
                    )
                );
            }

            const bubble = createElement(
                'div',
                'fd-bubble'
            );

            /*
            | Nama pengirim
            */

            if (!isMe) {

                const sender = createElement(
                    'div',
                    'fd-sender',
                    message.sender
                );

                if (isBot) {

                    sender.appendChild(
                        createElement(
                            'span',
                            'fd-bot-badge',
                            'BOT'
                        )
                    );

                } else if (message.is_admin) {

                    sender.appendChild(
                        createElement(
                            'span',
                            'fd-bot-badge',
                            'ADMIN'
                        )
                    );
                }

                bubble.appendChild(sender);
            }

            /*
            | Isi pesan
            */

            bubble.appendChild(
                createElement(
                    'div',
                    'fd-message-text',
                    message.body
                )
            );

            /*
            | Waktu dan centang
            */

            const meta = createElement(
                'div',
                'fd-message-meta'
            );

            meta.appendChild(
                createElement(
                    'span',
                    '',
                    message.created_at
                )
            );

            if (isMe) {

                const readStatus = createElement(
                    'span',
                    message.is_read ? 'fd-read' : '',
                    message.is_read ? '✓✓' : '✓'
                );

                readStatus.title = message.is_read
                    ? 'Pesan sudah dibaca'
                    : 'Pesan tersimpan di server';

                meta.appendChild(readStatus);
            }

            bubble.appendChild(meta);

            row.appendChild(bubble);

            fragment.appendChild(row);
        });

        messagesBox.replaceChildren(fragment);

        if (
            firstLoad
            || nearBottom
            || forceScroll
        ) {

            scrollToBottom();

        } else {

            messagesBox.scrollTop =
                previousScroll;
        }

        firstLoad = false;
    }

    /*
    |--------------------------------------------------------------------------
    | Gabungkan Pesan Berdasarkan ID
    |--------------------------------------------------------------------------
    */

    function mergeMessages(incoming) {

        const merged = new Map();

        messages.forEach(message => {

            merged.set(
                Number(message.id),
                message
            );
        });

        incoming.forEach(message => {

            if (!message) {
                return;
            }

            const old = merged.get(
                Number(message.id)
            );

            merged.set(
                Number(message.id),
                {
                    ...message,

                    is_read: Boolean(
                        message.is_read || old?.is_read
                    )
                }
            );
        });

        messages = Array.from(
            merged.values()
        ).sort((a, b) => {

            return Number(a.id) - Number(b.id);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | Ambil Pesan dari Database
    |--------------------------------------------------------------------------
    */

    async function loadMessages(
        forceScroll = false
    ) {

        if (
            !config.messagesUrl
            || isLoadingMessages
            || isSending
        ) {
            return;
        }

        isLoadingMessages = true;

        try {

            const data = await requestJson(
                config.messagesUrl
            );

            mergeMessages(
                Array.isArray(data.messages)
                    ? data.messages
                    : []
            );

            updateHumanMode(
                data.human_mode
            );

            renderMessages(
                messages,
                forceScroll
            );

            setConnection(true);

        } catch (error) {

            setConnection(false);

            if (firstLoad && messagesBox) {

                messagesBox.replaceChildren(
                    createElement(
                        'div',
                        'fd-empty',
                        'Gagal memuat pesan. Mencoba kembali...'
                    )
                );
            }

            console.error(error);

        } finally {

            isLoadingMessages = false;
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Input Pesan
    |--------------------------------------------------------------------------
    */

    function updateInput() {

        if (!input || !sendButton) {
            return;
        }

        const length =
            input.value.length;

        if (characterCount) {

            characterCount.textContent =
                length + ' / 2000';
        }

        sendButton.disabled =

            isSending

            || !input.value.trim()

            || length > 2000;

        quickButtons.forEach(button => {

            button.disabled = isSending;
        });

        input.style.height = 'auto';

        input.style.height =
            Math.min(input.scrollHeight, 110) + 'px';
    }

    /*
    |--------------------------------------------------------------------------
    | Kirim Pesan dan Tampilkan Balasan Bot
    |--------------------------------------------------------------------------
    */

    async function sendMessage() {

        if (
            !input
            || isSending
            || !config.sendUrl
        ) {
            return;
        }

        const body =
            input.value.trim();

        if (!body) {
            return;
        }

        if (body.length > 2000) {

            showError(
                'Pesan maksimal 2000 karakter.'
            );

            return;
        }

        clearError();

        isSending = true;

        input.readOnly = true;

        updateInput();

        if (sendLabel) {

            sendLabel.textContent =
                'Mengirim...';
        }

        let sent = false;

        try {

            const data = await requestJson(

                config.sendUrl,

                {
                    method: 'POST',

                    headers: {
                        'Content-Type': 'application/json'
                    },

                    body: JSON.stringify({
                        body: body
                    })
                }
            );

            if (!data.message) {

                throw new Error(
                    'Pengiriman belum terkonfirmasi oleh server.'
                );
            }

            /*
            | Tampilkan pesan pengguna.
            */

            mergeMessages([
                data.message
            ]);

            /*
            | Tampilkan jawaban otomatis dari server.
            */

            if (data.bot_message) {

                mergeMessages([
                    data.bot_message
                ]);
            }

            input.value = '';

            renderMessages(
                messages,
                true
            );

            setConnection(true);

            sent = true;

        } catch (error) {

            showError(
                error.message
                || 'Pesan gagal dikirim.'
            );

            setConnection(
                false,
                'Pengiriman belum terkonfirmasi'
            );

            console.error(error);

        } finally {

            isSending = false;

            input.readOnly = false;

            if (sendLabel) {

                sendLabel.textContent = 'Kirim';
            }

            updateInput();

            input.focus();
        }

        if (sent) {

            await loadMessages(true);

            await loadConversations();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Form Kirim Pesan
    |--------------------------------------------------------------------------
    */

    if (form && input) {

        form.addEventListener(
            'submit',
            function (event) {

                event.preventDefault();

                sendMessage();
            }
        );

        input.addEventListener(
            'input',
            updateInput
        );

        input.addEventListener(
            'keydown',
            function (event) {

                if (
                    event.key === 'Enter'
                    && !event.shiftKey
                    && !event.isComposing
                ) {

                    event.preventDefault();

                    if (!sendButton.disabled) {

                        form.requestSubmit();
                    }
                }
            }
        );

        updateInput();
    }

    /*
    |--------------------------------------------------------------------------
    | Pertanyaan Cepat
    |--------------------------------------------------------------------------
    */

    quickButtons.forEach(button => {

        button.addEventListener(
            'click',
            function () {

                if (
                    isSending
                    || !input
                    || humanMode
                ) {
                    return;
                }

                if (
                    input.value.trim()
                    && !window.confirm(
                        'Ganti pesan yang sedang kamu tulis dengan pertanyaan cepat?'
                    )
                ) {
                    return;
                }

                input.value =
                    button.dataset.question || '';

                updateInput();

                if (!sendButton.disabled) {

                    form.requestSubmit();
                }
            }
        );
    });

    /*
    |--------------------------------------------------------------------------
    | Pencarian
    |--------------------------------------------------------------------------
    */

    if (searchInput) {

        searchInput.addEventListener(
            'input',
            renderConversations
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Polling Otomatis
    |--------------------------------------------------------------------------
    */

    async function refreshChat() {

        if (
            isPolling
            || document.hidden
        ) {
            return;
        }

        isPolling = true;

        try {

            await loadMessages();

            await loadConversations();

        } finally {

            isPolling = false;
        }
    }

    async function startPolling() {

        await refreshChat();

        setTimeout(
            startPolling,
            config.pollingInterval
        );
    }

    document.addEventListener(
        'visibilitychange',
        function () {

            if (!document.hidden) {

                refreshChat();
            }
        }
    );

    window.addEventListener(
        'online',
        refreshChat
    );

    window.addEventListener(
        'offline',
        function () {

            setConnection(false);
        }
    );

    /*
    |--------------------------------------------------------------------------
    | Jalankan Live Chat
    |--------------------------------------------------------------------------
    */

    startPolling();

})();

</script>