<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark m-0 bg-[#09090b] p-0 overflow-x-hidden">
    <head>
        @include('partials.head')
    </head>
    <body class="relative min-h-screen m-0 bg-[#08080a] p-0 font-sans text-zinc-100 antialiased">
        <x-ambient-glow />
        <div class="animate-fade-up flex min-h-svh flex-col items-center justify-center gap-8 p-6 md:p-10">
            <x-brand-mark :href="route('home')" />

            <div class="liquid-glass rounded-3xl w-full max-w-md p-8 sm:p-10">
                {{ $slot }}
            </div>

            <p class="text-xs text-zinc-400">&copy; {{ now()->year }} {{ __('Warung Nasi & Katering Elan Putra') }}</p>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
