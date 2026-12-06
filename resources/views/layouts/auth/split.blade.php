<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark m-0 bg-[#09090b] p-0 overflow-x-hidden">
    <head>
        @include('partials.head')
    </head>
    <body class="relative min-h-screen m-0 bg-[#08080a] p-0 font-sans text-zinc-100 antialiased">
        <x-ambient-glow />
        <div class="relative grid h-dvh flex-col items-center justify-center px-8 sm:px-0 lg:max-w-none lg:grid-cols-2 lg:px-0">
            <div class="bg-muted relative hidden h-full flex-col p-10 text-white lg:flex dark:border-e dark:border-neutral-800">
                <div class="absolute inset-0 bg-neutral-900"></div>
                <a href="{{ route('home') }}" class="relative z-20 flex items-center text-lg font-bold text-white" wire:navigate>
                    <span class="mr-3 flex size-10 items-center justify-center rounded-xl bg-linear-to-br from-amber-400 to-orange-600 text-zinc-950 shadow-md">
                        <x-app-logo-icon class="size-6" />
                    </span>
                    <span>Tata<span class="text-amber-400">Kula</span></span>
                </a>

                @php
                    [$message, $author] = str(Illuminate\Foundation\Inspiring::quotes()->random())->explode('-');
                @endphp

                <div class="relative z-20 mt-auto">
                    <blockquote class="space-y-2">
                        <flux:heading size="lg">&ldquo;{{ trim($message) }}&rdquo;</flux:heading>
                        <footer><flux:heading>{{ trim($author) }}</flux:heading></footer>
                    </blockquote>
                </div>
            </div>
            <div class="w-full lg:p-8">
                <div class="mx-auto flex w-full flex-col justify-center space-y-6 sm:w-[350px]">
                    <x-brand-mark :href="route('home')" class="z-20 lg:hidden" />
                    {{ $slot }}
                </div>
            </div>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
