@php
    $isForgotRoute = request()->routeIs('password.request');
    $initialMode = ($isForgotRoute || $errors->has('reset_email')) ? 'forgot' : 'login';
    $showSplash = ! $errors->any() && ! session('status');
    $redirectUrl = (string) session('url.intended', route('dashboard'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark m-0 bg-[#09090b] p-0 overflow-x-hidden">
    <head>
        @include('partials.head', ['title' => $isForgotRoute ? __('Forgot password') : __('Log in')])
    </head>
    <body
        class="m-0 min-h-screen overflow-x-hidden bg-[#09090b] p-0 font-sans text-zinc-100 antialiased"
        x-data="loginFlow({ redirectUrl: @js($redirectUrl) })"
    >
        @if ($showSplash)
            <div
                x-data="{ hide: false, gone: false }"
                x-init="setTimeout(() => hide = true, 1700); setTimeout(() => gone = true, 2300)"
                x-show="! gone"
                x-bind:class="hide ? 'pointer-events-none scale-105 opacity-0' : 'opacity-100'"
                class="fixed inset-0 z-50 flex items-center justify-center overflow-hidden bg-[#09090b] transition-[opacity,transform] duration-500 ease-out"
                aria-hidden="true"
                data-test="splash-intro"
            >
                <div class="pointer-events-none absolute top-1/2 left-1/2 size-[34rem] -translate-x-1/2 -translate-y-1/2 rounded-full bg-amber-500/20 blur-[110px]"></div>

                <div class="relative flex flex-col items-start">
                    <div class="flex items-center gap-3.5 sm:gap-4">
                        <img
                            src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg"
                            alt="TataKula Icon"
                            class="splash-icon h-12 w-auto object-contain mix-blend-lighten drop-shadow-[0_0_24px_rgba(245,158,11,0.45)] sm:h-14"
                        >
                        <span class="splash-word flex items-center text-4xl leading-none font-extrabold tracking-[-0.03em] select-none sm:text-5xl">
                            <span class="text-white">Tata</span><span class="text-[#f59e0b]">Kula</span>
                        </span>
                    </div>
                    <span class="splash-line mt-3 block h-px w-full bg-gradient-to-r from-amber-400 via-orange-500 to-transparent"></span>
                </div>
            </div>
        @endif

        <main
            x-data="{ mode: '{{ $initialMode }}' }"
            data-mode="{{ $initialMode }}"
            x-bind:data-mode="mode"
            class="group/auth animate-fade-up relative grid min-h-screen w-full grid-cols-1 overflow-hidden bg-[#09090b] lg:grid-cols-2"
        >
            {{-- KIRI: slot form masuk --}}
            <section
                class="pointer-events-none relative z-10 hidden min-h-screen items-center justify-center px-8 py-10 transition-all duration-500 ease-out sm:px-14 lg:flex lg:-translate-x-8 lg:scale-[0.97] lg:px-16 lg:opacity-0 group-data-[mode=login]/auth:pointer-events-auto group-data-[mode=login]/auth:flex group-data-[mode=login]/auth:translate-x-0 group-data-[mode=login]/auth:scale-100 group-data-[mode=login]/auth:opacity-100 group-data-[mode=login]/auth:delay-200 group-data-[mode=login]/auth:duration-700 group-data-[mode=login]/auth:ease-[cubic-bezier(0.22,1,0.36,1)]"
                @if ($initialMode !== 'login') inert @endif
                x-bind:inert="mode !== 'login'"
            >
                <div class="mx-auto w-full max-w-md">
                    <x-auth-brand />

                    <div class="mb-9">
                        <h1 class="text-3xl font-bold tracking-tight text-white">{{ __('Selamat Datang') }}</h1>
                        <p class="mt-1.5 text-sm text-zinc-400">{{ __('Masuk untuk mengelola operasional warung & katering.') }}</p>
                    </div>

                    @unless ($isForgotRoute)
                        <x-auth-session-status class="mb-6 text-center" :status="session('status')" />
                    @endunless

                    <form method="POST" action="{{ route('login.store') }}" class="flex flex-col gap-6" x-on:submit.prevent="submit($event)" data-test="login-form">
                        @csrf

                        <div class="space-y-1">
                            <label for="email" class="text-[11px] font-semibold tracking-widest text-zinc-400 uppercase">{{ __('Email address') }}</label>
                            <input
                                id="email"
                                name="email"
                                type="email"
                                value="{{ $isForgotRoute ? '' : old('email') }}"
                                required
                                @unless ($isForgotRoute) autofocus @endunless
                                autocomplete="email"
                                placeholder="email@example.com"
                                class="w-full border-0 border-b border-zinc-700 bg-transparent px-1 py-2.5 text-zinc-100 placeholder-zinc-600 outline-none transition-colors duration-300 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:ring-0"
                            />
                            @if (! $isForgotRoute)
                                @error('email')
                                    <p class="pt-1 text-xs font-medium text-rose-500" role="alert" x-show="! fieldErrors.email">{{ $message }}</p>
                                @enderror
                            @endif
                            <p class="pt-1 text-xs font-medium text-rose-500" role="alert" x-show="fieldErrors.email" x-cloak x-text="fieldErrors.email" data-test="client-error-email"></p>
                        </div>

                        <div class="space-y-1" x-data="{ show: false }">
                            <label for="password" class="text-[11px] font-semibold tracking-widest text-zinc-400 uppercase">{{ __('Password') }}</label>
                            <div class="relative">
                                <input
                                    id="password"
                                    name="password"
                                    x-bind:type="show ? 'text' : 'password'"
                                    type="password"
                                    required
                                    autocomplete="current-password"
                                    placeholder="{{ __('Password') }}"
                                    class="w-full border-0 border-b border-zinc-700 bg-transparent py-2.5 ps-1 pe-10 text-zinc-100 placeholder-zinc-600 outline-none transition-colors duration-300 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:ring-0"
                                />
                                <button
                                    type="button"
                                    x-on:click="show = ! show"
                                    x-bind:aria-label="show ? '{{ __('Sembunyikan password') }}' : '{{ __('Tampilkan password') }}'"
                                    class="absolute inset-y-0 end-0 flex cursor-pointer items-center px-1 text-zinc-400 transition hover:text-amber-500"
                                    data-test="toggle-password"
                                >
                                    <flux:icon name="eye" variant="outline" class="size-5" x-show="! show" />
                                    <flux:icon name="eye-slash" variant="outline" class="size-5" x-show="show" x-cloak />
                                </button>
                            </div>
                            @error('password')
                                <p class="pt-1 text-xs font-medium text-rose-500" role="alert" x-show="! fieldErrors.password">{{ $message }}</p>
                            @enderror
                            <p class="pt-1 text-xs font-medium text-rose-500" role="alert" x-show="fieldErrors.password" x-cloak x-text="fieldErrors.password" data-test="client-error-password"></p>
                        </div>

                        <div class="flex items-center justify-between gap-4 text-sm">
                            <label class="flex cursor-pointer items-center gap-2 text-zinc-300">
                                <input
                                    type="checkbox"
                                    name="remember"
                                    value="1"
                                    @checked(old('remember'))
                                    class="size-4 cursor-pointer rounded border-zinc-400 accent-amber-500"
                                />
                                {{ __('Remember me') }}
                            </label>

                            @if (Route::has('password.request'))
                                <a
                                    href="{{ route('password.request') }}"
                                    class="font-medium text-amber-400 transition hover:text-amber-300"
                                    x-on:click.prevent="mode = 'forgot'; setTimeout(() => $refs.forgotEmail.focus(), 750)"
                                    data-test="forgot-password-link"
                                >
                                    {{ __('Lupa kata sandi?') }}
                                </a>
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="group mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-semibold tracking-wide text-zinc-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.45),0_8px_20px_-6px_rgba(0,0,0,0.6)] transition-all duration-200 hover:bg-amber-400 active:scale-[0.99] active:bg-amber-600"
                            data-test="login-button"
                        >
                            {{ __('Masuk ke Sistem') }}
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </button>
                    </form>
                </div>
            </section>

            {{-- KANAN: slot form lupa kata sandi --}}
            <section
                class="pointer-events-none relative z-10 hidden min-h-screen items-center justify-center px-8 py-10 transition-all duration-500 ease-out sm:px-14 lg:flex lg:translate-x-8 lg:scale-[0.97] lg:px-16 lg:opacity-0 group-data-[mode=forgot]/auth:pointer-events-auto group-data-[mode=forgot]/auth:flex group-data-[mode=forgot]/auth:translate-x-0 group-data-[mode=forgot]/auth:scale-100 group-data-[mode=forgot]/auth:opacity-100 group-data-[mode=forgot]/auth:delay-200 group-data-[mode=forgot]/auth:duration-700 group-data-[mode=forgot]/auth:ease-[cubic-bezier(0.22,1,0.36,1)]"
                @if ($initialMode !== 'forgot') inert @endif
                x-bind:inert="mode !== 'forgot'"
            >
                <div class="mx-auto w-full max-w-md">
                    <x-auth-brand />

                    <div class="mb-9">
                        <h2 class="text-3xl font-bold tracking-tight text-white">{{ __('Lupa Kata Sandi?') }}</h2>
                        <p class="mt-1.5 text-sm text-zinc-400">{{ __('Masukkan alamat email akun Anda untuk menerima tautan pengaturan ulang kata sandi.') }}</p>
                    </div>

                    @if ($isForgotRoute)
                        <x-auth-session-status class="mb-6" :status="session('status')" />
                    @endif

                    <form method="POST" action="{{ route('password.email') }}" class="flex flex-col gap-6">
                        @csrf

                        <div class="space-y-1">
                            <label for="forgot-email" class="text-[11px] font-semibold tracking-widest text-zinc-400 uppercase">{{ __('Email address') }}</label>
                            <input
                                id="forgot-email"
                                x-ref="forgotEmail"
                                name="email"
                                type="email"
                                value="{{ $isForgotRoute ? old('email') : '' }}"
                                required
                                autocomplete="email"
                                placeholder="email@example.com"
                                class="w-full border-0 border-b border-zinc-700 bg-transparent px-1 py-2.5 text-zinc-100 placeholder-zinc-600 outline-none transition-colors duration-300 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:ring-0"
                            />
                            @if ($isForgotRoute)
                                @error('email')
                                    <p class="pt-1 text-xs font-medium text-rose-500" role="alert">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <button
                            type="submit"
                            class="group mt-2 inline-flex w-full cursor-pointer items-center justify-center gap-2.5 rounded-xl bg-amber-500 px-6 py-3.5 text-sm font-semibold tracking-wide text-zinc-950 shadow-[inset_0_1px_0_rgba(255,255,255,0.45),0_8px_20px_-6px_rgba(0,0,0,0.6)] transition-all duration-200 hover:bg-amber-400 active:scale-[0.99] active:bg-amber-600"
                            data-test="email-password-reset-link-button"
                        >
                            {{ __('Kirim Tautan Pemulihan') }}
                            <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6" /></svg>
                        </button>
                    </form>

                    <a
                        href="{{ route('login') }}"
                        class="mt-8 inline-flex items-center gap-2 text-sm font-medium text-zinc-400 transition hover:text-amber-400"
                        x-on:click.prevent="mode = 'login'; setTimeout(() => document.getElementById('email').focus(), 750)"
                        data-test="back-to-login-link"
                    >
                        <span aria-hidden="true">&larr;</span> {{ __('Kembali ke Halaman Masuk') }}
                    </a>
                </div>
            </section>

            {{-- TIRAI GELOMBANG: gradien kuliner dengan 3 bola 3D, meluncur kiri/kanan --}}
            <aside
                class="pointer-events-none fixed inset-y-0 left-0 z-30 hidden w-1/2 translate-x-full transform-gpu bg-gradient-to-br from-amber-500 via-orange-600 to-[#1f0b00] shadow-[0_0_90px_rgba(0,0,0,0.9)] transition-transform duration-[900ms] ease-[cubic-bezier(0.22,1,0.36,1)] will-change-transform lg:flex group-data-[mode=forgot]/auth:translate-x-0"
                aria-hidden="true"
                data-test="slide-panel"
            >
                {{-- Gelombang tepi kiri: tampil saat mode masuk --}}
                <svg
                    class="pointer-events-none absolute -top-px -bottom-px -left-px z-10 block h-[calc(100%+2px)] w-[calc(7rem+1px)] fill-[#09090b] opacity-100 transition-opacity duration-500 group-data-[mode=forgot]/auth:opacity-0"
                    viewBox="0 0 100 600"
                    preserveAspectRatio="none"
                    data-test="wave-divider"
                >
                    <path d="M0,0 L18,0 C78,70 -12,150 34,250 C80,350 96,430 42,510 C18,548 30,580 62,600 L0,600 Z" />
                </svg>

                {{-- Gelombang tepi kanan: tampil saat mode lupa kata sandi --}}
                <svg
                    class="pointer-events-none absolute -top-px -right-px -bottom-px z-10 block h-[calc(100%+2px)] w-[calc(7rem+1px)] scale-x-[-1] fill-[#09090b] opacity-0 transition-opacity duration-500 group-data-[mode=forgot]/auth:opacity-100"
                    viewBox="0 0 100 600"
                    preserveAspectRatio="none"
                >
                    <path d="M0,0 L18,0 C78,70 -12,150 34,250 C80,350 96,430 42,510 C18,548 30,580 62,600 L0,600 Z" />
                </svg>

                {{-- Lapisan bola 3D dengan paralaks kedalaman (dipotong tepi panel) --}}
                <div class="absolute inset-0 overflow-hidden">
                    @php
                        $orbs = [
                            ['pos' => 'top-8 right-10 size-72', 'shift' => 'group-data-[mode=forgot]/auth:-translate-x-6 group-data-[mode=forgot]/auth:scale-105', 'duration' => '8s', 'delay' => '0s'],
                            ['pos' => 'top-[36%] left-12 size-44', 'shift' => 'group-data-[mode=forgot]/auth:translate-x-5', 'duration' => '10s', 'delay' => '-4s'],
                            ['pos' => '-bottom-20 left-[28%] size-64', 'shift' => 'group-data-[mode=forgot]/auth:-translate-x-4', 'duration' => '12s', 'delay' => '-7s'],
                        ];
                    @endphp

                    @foreach ($orbs as $orb)
                        <div class="absolute {{ $orb['pos'] }} {{ $orb['shift'] }} transform-gpu transition-transform duration-[1100ms] ease-[cubic-bezier(0.22,1,0.36,1)]">
                            <div
                                class="animate-orb-float relative size-full overflow-hidden rounded-full shadow-[0_25px_50px_-12px_rgba(0,0,0,0.65)]"
                                style="background: radial-gradient(circle at 32% 28%, #fde68a 0%, #f59e0b 42%, #b45309 82%, #78350f 100%); animation-duration: {{ $orb['duration'] }}; animation-delay: {{ $orb['delay'] }};"
                            >
                                <div class="absolute top-[-10%] left-1/2 -ml-[11%] h-[120%] w-[22%] -rotate-[24deg] bg-gradient-to-b from-white/30 via-white/10 to-transparent"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </aside>
        </main>


        {{-- OVERLAY UMPAN BALIK LOGIN: loading, berhasil, gagal --}}
        <div
            x-show="status !== 'idle'"
            x-cloak
            x-transition.opacity.duration.200ms
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4 backdrop-blur-md"
            role="status"
            aria-live="polite"
            data-test="login-feedback"
        >
            <div class="flex w-72 flex-col items-center rounded-3xl border border-white/15 bg-[#111114]/95 p-7 text-center shadow-2xl">
                <div class="relative flex size-16 items-center justify-center">
                    <div x-show="status === 'loading'" x-transition.scale.origin.center.duration.200ms class="absolute inset-0" data-test="login-spinner">
                        <span class="absolute inset-0 rounded-full border-4 border-white/10"></span>
                        <span class="absolute inset-0 animate-spin rounded-full border-4 border-transparent border-t-amber-400 border-r-orange-500"></span>
                        <span class="login-spin-reverse absolute inset-2.5 rounded-full border-[3px] border-transparent border-b-orange-400/80"></span>
                    </div>

                    <div
                        x-show="status === 'success'"
                        x-cloak
                        x-transition.scale.origin.center.duration.300ms
                        class="flex h-16 w-16 items-center justify-center rounded-full border-2 border-emerald-400 bg-emerald-500/20 shadow-[0_0_30px_rgba(16,185,129,0.5)]"
                        data-test="login-success-icon"
                    >
                        <svg class="size-8 text-emerald-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path class="animate-draw-check" d="M5 12.5l4.5 4.5L19 7.5" />
                        </svg>
                    </div>

                    <div
                        x-show="status === 'error'"
                        x-cloak
                        x-transition.scale.origin.center.duration.300ms
                        class="animate-shake flex h-16 w-16 items-center justify-center rounded-full border-2 border-rose-400 bg-rose-500/20 shadow-[0_0_30px_rgba(244,63,94,0.5)]"
                        data-test="login-error-icon"
                    >
                        <svg class="size-8 text-rose-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path class="animate-draw-check" d="M6 6l12 12" />
                            <path class="animate-draw-check animate-draw-check-delay" d="M18 6L6 18" />
                        </svg>
                    </div>
                </div>

                <p class="mt-5 text-base font-semibold text-white" x-text="title"></p>
                <p class="mt-1 text-sm text-zinc-400" x-show="subtitle !== ''" x-text="subtitle"></p>
            </div>
        </div>

        @fluxScripts
    </body>
</html>
