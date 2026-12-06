@props(['href', 'icon', 'label', 'current' => false])

@php
    $wideClasses = $current
        ? 'w-full flex items-center justify-start gap-3 px-3 py-1.5 rounded-xl text-[13.5px] font-semibold bg-gradient-to-r from-amber-500 to-orange-500 text-white shadow-[0_0_20px_rgba(245,158,11,0.4)]'
        : 'w-full flex items-center justify-start gap-3 px-3 py-1.5 rounded-xl text-[13.5px] font-medium text-zinc-300 hover:bg-white/[0.08] hover:text-white';
    $railClasses = $current
        ? 'mini-rail-active-notch w-full h-11 flex items-center justify-center pr-2.5 text-white'
        : 'w-full h-11 flex items-center justify-center pr-2.5 rounded-l-full text-zinc-400 hover:text-white hover:bg-white/[0.07] transition-colors';
@endphp

{{-- `wide` datang dari x-data di layouts/app/sidebar: true saat sidebar terbuka atau drawer mobile. --}}
<a
    href="{{ $href }}"
    wire:navigate
    aria-label="{{ $label }}"
    @if ($current) aria-current="page" @endif
    x-bind:class="wide ? '{{ $wideClasses }}' : '{{ $railClasses }}'"
    {{ $attributes->class('group/nav relative transition-all duration-200') }}
>
    <flux:icon :name="$icon" class="block size-5 shrink-0" />
    <span x-show="wide" class="truncate text-[13.5px] leading-tight font-medium tracking-tight">{{ $label }}</span>
</a>
