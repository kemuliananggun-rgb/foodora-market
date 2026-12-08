@props([
    'type' => 'info',
    'message' => null,
])

@php
    $styles = [
        'success' => 'bg-[#DCFCE7] text-[#166534] border-[#BBF7D0]',
        'error' => 'bg-[#FEE2E2] text-[#991B1B] border-[#FECACA]',
        'info' => 'bg-[#E3EAF3] text-[#0B1930] border-[#CBD5E1]',
    ];
    $style = $styles[$type] ?? $styles['info'];
@endphp

<div {{ $attributes->merge(['class' => "flex items-start gap-3 rounded-[12px] border px-4 py-3.5 text-sm font-medium {$style}"]) }}>
    @if ($type === 'success')
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.5 12.5l2.5 2.5 4.5-5"/>
        </svg>
    @elseif ($type === 'error')
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01"/>
        </svg>
    @else
        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <circle cx="12" cy="12" r="9"/>
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 16v-4m0-4h.01"/>
        </svg>
    @endif

    <div class="flex-1 min-w-0">
        @if ($message)
            {{ $message }}
        @else
            {{ $slot }}
        @endif
    </div>
</div>
