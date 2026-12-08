<x-app-layout title="Ulasan & Komplain — Foodora Seller">
    <div class="space-y-5">
        <div>
            <h1 class="text-xl font-extrabold text-[#0B1930]">Ulasan Pembeli &amp; Komplain Pesanan</h1>
            <p class="text-xs text-[#57534E] mt-0.5">Balas ulasan pelanggan dan berikan klarifikasi pada pengajuan retur/komplain pesanan.</p>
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

        {{-- Ringkasan Performa Ulasan & Komplain --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="bg-[#0B1930] text-white rounded-[12px] p-4">
                <p class="text-xs text-slate-300 font-semibold">Rating Rata-rata Toko</p>
                <p class="text-2xl font-extrabold mt-1">
                    {{ $averageRating > 0 ? number_format($averageRating, 1) . ' / 5.0' : 'Belum ada rating' }}
                </p>
                <p class="text-[11px] text-slate-300 mt-1">Dari total {{ method_exists($reviews, 'total') ? $reviews->total() : 0 }} ulasan produk</p>
            </div>

            <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4">
                <p class="text-xs text-[#57534E] font-semibold">Ulasan Belum Dibalas</p>
                <p class="text-2xl font-extrabold text-amber-600 mt-1">{{ $unrepliedCount }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Segera balas untuk tingkatkan kepercayaan pembeli</p>
            </div>

            <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4">
                <p class="text-xs text-[#57534E] font-semibold">Komplain / Retur Aktif</p>
                <p class="text-2xl font-extrabold text-[#0B1930] mt-1">{{ $openComplaintsCount }}</p>
                <p class="text-[11px] text-[#57534E] mt-1">Membutuhkan tanggapan atau tinjauan Admin</p>
            </div>
        </div>

        {{-- Tab Navigasi --}}
        <div class="flex items-center gap-2 border-b border-[#E7E5E4] pb-3">
            <a href="{{ route('vendor.interactions.index', ['tab' => 'reviews']) }}"
               class="px-4 py-2 rounded-[8px] text-xs font-extrabold transition {{ $tab === 'reviews' ? 'bg-[#0B1930] text-white' : 'bg-white border border-[#E7E5E4] text-[#0B1930]' }}">
                Ulasan Produk ({{ method_exists($reviews, 'total') ? $reviews->total() : 0 }})
            </a>
            <a href="{{ route('vendor.interactions.index', ['tab' => 'complaints']) }}"
               class="px-4 py-2 rounded-[8px] text-xs font-extrabold transition {{ $tab === 'complaints' ? 'bg-[#0B1930] text-white' : 'bg-white border border-[#E7E5E4] text-[#0B1930]' }}">
                Komplain &amp; Retur ({{ method_exists($complaints, 'total') ? $complaints->total() : 0 }})
            </a>
        </div>

        @if ($tab === 'complaints')
            {{-- Daftar Komplain --}}
            <div class="space-y-3">
                @forelse ($complaints as $comp)
                    <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-extrabold text-[#0B1930]">Invoice {{ $comp->order?->invoice_number ?? '-' }}</span>
                                <span class="text-xs text-[#57534E]"> &bull; Pembeli: {{ $comp->user?->name ?? '-' }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded text-[11px] font-bold uppercase bg-[#EAF0F8] text-[#0B1930]">
                                Status: {{ $comp->status }}
                            </span>
                        </div>

                        <p class="text-xs text-[#1F2937] bg-[#F8FAFC] p-3 rounded-[8px] border border-[#E2E8F0]">
                            <strong>Keluhan Pembeli:</strong> {{ $comp->reason }}
                        </p>

                        @if (filled($comp->photo_path))
                            @php
                                $evidencePath = trim((string) $comp->photo_path);
                                $evidenceScheme = parse_url($evidencePath, PHP_URL_SCHEME);
                                $evidenceUrl = filter_var($evidencePath, FILTER_VALIDATE_URL)
                                    && in_array(strtolower((string) $evidenceScheme), ['http', 'https'], true)
                                        ? $evidencePath
                                        : asset('storage/' . ltrim($evidencePath, '/'));
                            @endphp
                            <a href="{{ $evidenceUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex flex-col items-start gap-1.5"
                               aria-label="Buka foto bukti komplain">
                                <img src="{{ $evidenceUrl }}"
                                     alt="Foto bukti komplain"
                                     loading="lazy"
                                     class="h-28 w-28 rounded-lg border border-[#E7E5E4] object-cover">
                                <span class="text-[11px] font-semibold text-[#34547C]">Lihat foto bukti</span>
                            </a>
                        @endif

                        @if ($comp->seller_note)
                            <p class="text-xs text-emerald-900 bg-emerald-50 p-3 rounded-[8px] border border-emerald-200">
                                <strong>Tanggapan Anda:</strong> {{ $comp->seller_note }}
                            </p>
                        @endif

                        @if (!in_array($comp->status, ['resolved', 'rejected'], true))
                            <form method="POST" action="{{ route('vendor.interactions.complaints.respond', $comp) }}" class="flex flex-col sm:flex-row gap-2">
                                @csrf
                                @method('PATCH')
                                <input type="text"
                                       name="seller_note"
                                       value="{{ old('seller_note', $comp->seller_note) }}"
                                       required
                                       maxlength="500"
                                       placeholder="Tulis penjelasan atau solusi untuk pembeli &amp; admin..."
                                       class="foodora-input !rounded-[8px] !min-h-[38px] flex-1 text-xs">
                                <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848]">
                                    {{ $comp->seller_note ? 'Perbarui Tanggapan' : 'Kirim Tanggapan' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-10 text-center text-xs text-[#57534E]">
                        Belum ada komplain atau pengajuan retur untuk toko Anda.
                    </div>
                @endforelse

                @if (method_exists($complaints, 'hasPages') && $complaints->hasPages())
                    <div class="pt-2">
                        {{ $complaints->links() }}
                    </div>
                @endif
            </div>
        @else
            {{-- Daftar Ulasan --}}
            <div class="space-y-3">
                @forelse ($reviews as $rev)
                    <div x-data="{ editingReply: false }" class="bg-white border border-[#E7E5E4] rounded-[12px] p-4 space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="text-xs font-extrabold text-[#0B1930]">{{ $rev->product?->name ?? 'Produk' }}</span>
                                <span class="text-xs text-[#57534E]"> &bull; oleh {{ $rev->user?->name ?? 'Pembeli' }}</span>
                                <span class="text-[11px] text-[#78716C]"> &bull; {{ $rev->created_at?->format('d M Y') }}</span>
                            </div>
                            <span class="text-xs font-extrabold text-amber-500">
                                {{ str_repeat('★', (int) $rev->rating) }}{{ str_repeat('☆', max(0, 5 - (int) $rev->rating)) }} ({{ $rev->rating }}/5)
                            </span>
                        </div>

                        <p class="text-xs text-[#1F2937]">{{ $rev->comment ?: 'Pembeli memberikan rating tanpa komentar.' }}</p>

                        @if (filled($rev->image))
                            @php
                                $reviewImagePath = trim((string) $rev->image);
                                $reviewImageScheme = parse_url($reviewImagePath, PHP_URL_SCHEME);
                                $reviewImageUrl = filter_var($reviewImagePath, FILTER_VALIDATE_URL)
                                    && in_array(strtolower((string) $reviewImageScheme), ['http', 'https'], true)
                                        ? $reviewImagePath
                                        : asset('storage/' . ltrim($reviewImagePath, '/'));
                            @endphp
                            <a href="{{ $reviewImageUrl }}"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="inline-flex flex-col items-start gap-1.5"
                               aria-label="Buka foto ulasan">
                                <img src="{{ $reviewImageUrl }}"
                                     alt="Foto ulasan pembeli"
                                     loading="lazy"
                                     class="h-20 w-20 rounded-lg border border-[#E7E5E4] object-cover">
                                <span class="text-[11px] font-semibold text-[#34547C]">Lihat foto ulasan</span>
                            </a>
                        @endif

                        @if ($rev->seller_reply)
                            <div x-show="!editingReply" class="bg-[#F8FAFC] border-l-4 border-[#0B1930] p-3 rounded-r-[8px] text-xs text-[#1F2937] flex items-start justify-between gap-3">
                                <div>
                                    <div class="font-extrabold text-[#0B1930] mb-0.5">Balasan Penjual:</div>
                                    <div>{{ $rev->seller_reply }}</div>
                                </div>
                                <button type="button" @click="editingReply = true" class="text-[11px] font-bold text-[#0B1930] underline shrink-0">
                                    Edit
                                </button>
                            </div>

                            <form x-show="editingReply" x-cloak method="POST" action="{{ route('vendor.interactions.reviews.reply', $rev) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="seller_reply" value="{{ $rev->seller_reply }}" required maxlength="500" class="foodora-input !rounded-[8px] !min-h-[38px] flex-1 text-xs">
                                <div class="flex gap-1.5">
                                    <button type="button" @click="editingReply = false" class="px-3 py-2 rounded-[8px] border border-[#CBD5E1] text-xs font-bold text-[#0B1930]">
                                        Batal
                                    </button>
                                    <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848]">
                                        Simpan
                                    </button>
                                </div>
                            </form>
                        @else
                            <form method="POST" action="{{ route('vendor.interactions.reviews.reply', $rev) }}" class="flex flex-col sm:flex-row gap-2 pt-1">
                                @csrf
                                @method('PATCH')
                                <input type="text" name="seller_reply" required maxlength="500" placeholder="Tulis balasan ramah untuk ulasan pembeli..." class="foodora-input !rounded-[8px] !min-h-[38px] flex-1 text-xs">
                                <button type="submit" class="px-4 py-2 rounded-[8px] bg-[#0B1930] text-white text-xs font-extrabold hover:bg-[#162848]">
                                    Balas Ulasan
                                </button>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="bg-white border border-[#E7E5E4] rounded-[12px] p-10 text-center text-xs text-[#57534E]">
                        Belum ada ulasan pembeli untuk produk toko Anda.
                    </div>
                @endforelse

                @if (method_exists($reviews, 'hasPages') && $reviews->hasPages())
                    <div class="pt-2">
                        {{ $reviews->links() }}
                    </div>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>