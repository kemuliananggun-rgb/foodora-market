@props([
    'minWidth' => 'min-w-[720px]',
])

<div {{ $attributes->merge(['class' => 'w-full overflow-x-auto rounded-[6px] border border-[#E7E5E4] bg-white']) }}>
    <table class="w-full {{ $minWidth }} text-left text-xs sm:text-sm text-[#1F2937]">
        {{ $slot }}
    </table>
</div>
