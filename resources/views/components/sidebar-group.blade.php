@props(['heading'])

{{-- Grup pertama tanpa garis atas; grup berikutnya diberi pemisah lega saat sidebar terbuka. --}}
<div
    {{ $attributes->class('group/sg') }}
    x-bind:class="wide ? 'grid mt-3 border-t border-white/[0.08] pt-1.5 first:mt-0 first:border-t-0 first:pb-1 first:pt-0' : 'flex w-full flex-col items-center'"
>
    <div x-show="wide" class="mb-2 px-3.5 text-[10.5px] font-bold tracking-[0.08em] text-zinc-400 uppercase">{{ $heading }}</div>
    <div x-show="! wide" x-cloak class="flex w-full justify-center pr-2.5 group-first/sg:hidden"><div class="my-1 mx-auto w-6 border-t border-white/10"></div></div>
    <div class="space-y-1" x-bind:class="wide ? '' : 'w-full'">{{ $slot }}</div>
</div>
