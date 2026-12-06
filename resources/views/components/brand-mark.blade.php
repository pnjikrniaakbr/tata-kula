@props([
    'href' => null,
])

<a
    @if ($href) href="{{ $href }}" wire:navigate @endif
    {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 text-center']) }}
    data-test="brand-mark"
>
    <span class="flex size-14 items-center justify-center rounded-2xl bg-linear-to-br from-amber-400 to-orange-600 text-zinc-950 shadow-[0_0_30px_rgba(245,158,11,0.45)] ring-1 ring-white/20">
        <x-app-logo-icon class="size-8" />
    </span>

    <span class="flex flex-col gap-1">
        <span class="bg-gradient-to-r from-amber-200 via-amber-400 to-orange-500 bg-clip-text text-3xl leading-none font-extrabold tracking-tight text-transparent">TataKula</span>
        <span class="text-sm font-medium text-zinc-300">{{ __('Warung Nasi & Katering Elan Putra') }}</span>
    </span>
</a>
