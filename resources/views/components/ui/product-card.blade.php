@props(['product'])

@php
    $soldTotal = (int) ($product->sold_count ?? $product->sold_total ?? 0);
    $isOutOfStock = (int) $product->stock <= 0;
@endphp

<a href="{{ route('products.show', $product->slug) }}"
   class="group flex flex-col bg-white rounded-[12px] border border-[#E7E5E4] overflow-hidden hover:border-[#34547C] hover:shadow-sm transition duration-150">
    <div class="relative aspect-[4/3] w-full bg-[#E3EAF3] overflow-hidden">
        @if ($product->image)
            <img src="{{ asset('storage/' . $product->image) }}"
                 alt="{{ $product->name }}"
                 loading="lazy"
                 class="w-full h-full object-cover group-hover:scale-[1.03] transition duration-300">
        @else
            <div class="w-full h-full flex flex-col items-center justify-center text-[#34547C]">
                <svg class="w-10 h-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 2v7a3 3 0 003 3h2a3 3 0 003-3V2M7 2v20M21 2c-4 0-6 4-6 8v3h6M21 2v20"/>
                </svg>
            </div>
        @endif

        @if ($isOutOfStock)
            <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#FEE2E2] text-[#991B1B]">
                Habis
            </span>
        @elseif ($product->category)
            <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-[#E3EAF3] text-[#0B1930]">
                {{ $product->category->name }}
            </span>
        @endif
    </div>

    <div class="p-4 flex-1 flex flex-col justify-between gap-2.5">
        <div>
            <h3 class="text-sm font-semibold text-[#1F2937] line-clamp-2 leading-snug group-hover:text-[#0B1930]">
                {{ $product->name }}
            </h3>
            <p class="mt-1.5 text-base font-extrabold text-[#0B1930]">
                Rp{{ number_format($product->price, 0, ',', '.') }}
            </p>
        </div>

        <div class="pt-2 border-t border-[#E7E5E4] flex items-center justify-between gap-2 text-xs text-[#57534E]">
            <span class="inline-flex items-center gap-1 min-w-0 truncate">
                <svg class="w-3.5 h-3.5 shrink-0 text-[#34547C]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-6-5.33-6-10a6 6 0 1112 0c0 4.67-6 10-6 10z"/>
                    <circle cx="12" cy="11" r="2"/>
                </svg>
                <span class="truncate">{{ $product->shop?->city ?: 'Indonesia' }}</span>
            </span>

            <span class="shrink-0 font-medium text-[#57534E]">
                {{ number_format($soldTotal, 0, ',', '.') }} terjual
            </span>
        </div>
    </div>
</a>
