<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark m-0 bg-[#09090b] p-0 overflow-x-hidden">
    <head>
        @include('partials.head')
    </head>
    <body
        class="relative min-h-screen m-0 bg-[#09090b] p-0 font-sans text-zinc-100 antialiased"
        x-data="{
            sidebarOpen: JSON.parse(localStorage.getItem('tatakula_sidebar_open') ?? String(window.innerWidth >= 1280)),
            mobileOpen: false,
            desktop: window.matchMedia('(min-width: 1024px)').matches,
            isToggling: false,
            get wide() { return this.sidebarOpen || ! this.desktop; },
            init() {
                window.matchMedia('(min-width: 1024px)').addEventListener('change', (e) => { this.desktop = e.matches; });
            },
            toggleSidebar() {
                this.isToggling = true;
                this.sidebarOpen = ! this.sidebarOpen;
                localStorage.setItem('tatakula_sidebar_open', JSON.stringify(this.sidebarOpen));
                setTimeout(() => {
                    this.isToggling = false;
                    window.dispatchEvent(new Event('resize'));
                }, 320);
            }
        }"
    >
        <x-ambient-glow />
        <flux:sidebar
            collapsible="mobile"
            data-test="sidebar"
            class="sidebar-scroll relative m-3 max-lg:!m-0 max-lg:!rounded-none max-lg:!z-50 max-lg:w-72 sm:max-lg:w-80 max-lg:max-w-[85vw] flex flex-col !gap-0 rounded-[26px] !border !border-white/10 !bg-[#121215]/95 shadow-[0_20px_50px_rgba(0,0,0,0.85)] max-lg:shadow-2xl backdrop-blur-2xl overflow-visible max-lg:overflow-y-auto lg:sticky lg:top-3 lg:my-3 lg:ml-3 lg:mr-1.5 lg:h-[calc(100vh-1.5rem)] lg:justify-between lg:self-start max-lg:data-flux-sidebar-collapsed-mobile:!shadow-none max-lg:data-flux-sidebar-collapsed-mobile:!border-none"
            x-bind:class="[
                wide ? 'lg:w-[252px] 2xl:lg:w-[272px] lg:!p-3' : 'lg:w-[74px] lg:!p-0',
                isToggling ? 'lg:transition-all lg:duration-300 lg:ease-[cubic-bezier(0.22,1,0.36,1)]' : ''
            ]"
        >
            <button
                type="button"
                data-test="sidebar-toggle"
                @click="toggleSidebar()"
                x-bind:title="sidebarOpen ? 'Ciutkan sidebar' : 'Lebarkan sidebar'"
                x-bind:aria-label="sidebarOpen ? 'Ciutkan sidebar' : 'Lebarkan sidebar'"
                class="absolute top-[18px] -right-3.5 z-40 hidden h-7 w-7 cursor-pointer items-center justify-center rounded-full border border-amber-500/45 bg-[#18181b] text-amber-400 shadow-[0_4px_14px_rgba(0,0,0,0.8)] transition-all duration-200 hover:bg-amber-500 hover:text-white lg:flex"
                            >
                <svg x-show="sidebarOpen" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m11 17-5-5 5-5M18 17l-5-5 5-5" /></svg>
                <svg x-show="! sidebarOpen" x-cloak class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m13 17 5-5-5-5M6 17l5-5-5-5" /></svg>
            </button>

            <div class="flex shrink-0 items-center border-b border-white/10" x-bind:class="wide ? 'px-4 py-3.5' : 'justify-center px-0 py-3.5'">
                <a href="{{ route('dashboard') }}" wire:navigate data-test="app-logo" class="flex min-w-0 flex-1 items-center" x-bind:class="wide ? '' : 'justify-center'">
                    <img
                        x-show="wide"
                        src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684603/image_2.svg"
                        alt="TataKula"
                        class="h-10 w-auto max-w-[180px] object-contain object-left mix-blend-lighten select-none"
                    />
                    <img
                        x-show="! wide"
                        x-cloak
                        src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg"
                        alt="TataKula"
                        class="mx-auto h-8 w-8 object-contain mix-blend-lighten select-none"
                    />
                </a>
                <flux:sidebar.collapse class="lg:hidden text-zinc-300 hover:text-white min-h-[44px] min-w-[44px] flex items-center justify-center cursor-pointer" />
            </div>

            <flux:sidebar.nav
                class="sidebar-nav sidebar-scroll flex-1 min-h-0 overflow-y-auto pr-1 flex flex-col justify-start"
                x-bind:class="wide ? 'px-3 py-1' : 'pl-2.5 pr-0 py-3'"
            >
                <x-sidebar-group :heading="__('Menu Utama')">
                    <x-sidebar-link
                        icon="home"
                        :href="route('dashboard')"
                        :current="request()->routeIs('dashboard')"
                        data-test="nav-dashboard"
                        :label="__('Dashboard')"
                    />
                </x-sidebar-group>

                @can('view-pos')
                    <x-sidebar-group :heading="__('Penjualan & Kasir')">
                        <x-sidebar-link
                        icon="shopping-cart"
                        :href="route('pos')"
                        :current="request()->routeIs('pos')"
                        data-test="nav-pos"
                        :label="__('POS Kasir')"
                    />
                    </x-sidebar-group>
                @endcan

                @can('view-catering')
                    <x-sidebar-group :heading="__('Katering & Piutang')">
                        <x-sidebar-link
                        icon="truck"
                        :href="route('catering.index')"
                        :current="request()->routeIs('catering.*')"
                        data-test="nav-catering"
                        :label="__('Pesanan Katering')"
                    />

                        @can('manage-receivables')
                            <x-sidebar-link
                        icon="banknotes"
                        :href="route('ledger.index')"
                        :current="request()->routeIs('ledger.*')"
                        data-test="nav-ledger"
                        :label="__('Buku Kasbon / Piutang')"
                    />
                        @endcan
                    </x-sidebar-group>
                @endcan

                @can('manage-procurement')
                    <x-sidebar-group :heading="__('Dapur & Pengadaan')">
                        <x-sidebar-link
                        icon="archive-box"
                        :href="route('inventory.index')"
                        :current="request()->routeIs('inventory.index')"
                        data-test="nav-inventory"
                        :label="__('Bahan Baku')"
                    />
                        <x-sidebar-link
                        icon="shopping-cart"
                        :href="route('procurements.index')"
                        :current="request()->routeIs('procurements.*')"
                        data-test="nav-procurements"
                        :label="__('Pengadaan Belanja')"
                    />
                    </x-sidebar-group>
                @endcan

                @can('manage-recipes')
                    <x-sidebar-group :heading="__('Resep & Menu')">
                        <x-sidebar-link
                        icon="book-open"
                        :href="route('menus.index')"
                        :current="request()->routeIs('menus.*')"
                        data-test="nav-menus"
                        :label="__('Katalog Menu')"
                    />
                    </x-sidebar-group>
                @endcan

                @can('manage-staff')
                    <x-sidebar-group :heading="__('Administrasi')">
                        <x-sidebar-link
                        icon="users"
                        :href="route('staff.index')"
                        :current="request()->routeIs('staff.index')"
                        data-test="nav-staff"
                        :label="__('Manajemen Staf')"
                    />
                    </x-sidebar-group>
                @endcan
            </flux:sidebar.nav>

            <div class="mt-auto shrink-0 border-t border-white/10" x-bind:class="wide ? 'px-3 pt-2 pb-3' : 'flex items-center justify-center px-0 pt-2 pb-3'">
                <x-desktop-user-menu :name="auth()->user()->name" />
            </div>
        </flux:sidebar>

        <!-- Mobile Header Bar -->
        <flux:header class="liquid-glass-pill sticky top-2 z-20 mx-3 mt-2 mb-2 flex h-14 items-center justify-between rounded-full !border !border-white/15 !bg-[#111114]/95 shadow-[0_12px_36px_rgba(0,0,0,0.85)] backdrop-blur-2xl !px-3 sm:mx-4 sm:!px-4 transition-all duration-200 lg:hidden">
            <flux:sidebar.toggle class="lg:hidden text-zinc-300 hover:text-white min-h-[44px] min-w-[44px] shrink-0 flex items-center justify-center cursor-pointer rounded-full" icon="bars-2" inset="left" />

            <a href="{{ route('dashboard') }}" wire:navigate class="flex flex-1 items-center justify-center gap-2.5 min-h-[44px] rounded-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/60" aria-label="TataKula Home">
                <img
                    src="https://res.cloudinary.com/aeweoxuv/image/upload/v1794684602/image_1.svg"
                    alt="TataKula Logo"
                    class="h-8 w-8 object-contain mix-blend-lighten select-none"
                />
                <span class="text-lg font-bold tracking-tight select-none"><span class="text-white">Tata</span><span class="text-amber-500">Kula</span></span>
            </a>

            <div class="size-11 shrink-0" aria-hidden="true"></div>
        </flux:header>

        {{ $slot }}

        {{-- Konfirmasi logout --}}
        <div
            x-data="{ openLogout: false }"
            @open-logout-modal.window="openLogout = true"
            @keydown.escape.window="openLogout = false"
        >
            <div
                x-show="openLogout"
                x-cloak
                x-transition.opacity.duration.200ms
                class="fixed inset-0 z-[75] flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __('Konfirmasi Keluar') }}"
                data-test="logout-modal"
            >
                <div class="w-[95vw] sm:w-full max-w-sm max-h-[85vh] overflow-y-auto rounded-3xl border border-white/15 bg-[#111114] p-6 text-center shadow-[0_25px_70px_rgba(0,0,0,0.95)]">
                    <div class="mx-auto mb-4 flex size-14 items-center justify-center rounded-2xl border border-rose-500/35 bg-rose-500/15 text-rose-400">
                        <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><path d="m16 17 5-5-5-5" /><path d="M21 12H9" /></svg>
                    </div>

                    <h2 class="text-lg font-bold text-white">{{ __('Konfirmasi Keluar') }}</h2>
                    <p class="mt-1.5 mb-6 text-sm text-zinc-400">{{ __('Apakah Anda yakin ingin keluar dari aplikasi TataKula?') }}</p>

                    <div class="grid grid-cols-2 gap-3">
                        <button
                            type="button"
                            @click="openLogout = false"
                            class="btn-batal flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl border border-rose-400/50 bg-rose-500/20 py-2.5 text-sm font-semibold text-rose-200 shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200 hover:bg-rose-600 hover:text-white"
                            data-test="logout-cancel"
                        >
                            {{ __('Batal') }}
                        </button>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="flex min-h-[44px] w-full cursor-pointer items-center justify-center rounded-xl bg-gradient-to-r from-rose-500 to-orange-600 py-2.5 text-sm font-semibold text-white shadow-[0_6px_20px_rgba(244,63,94,0.4)] transition hover:from-rose-400 hover:to-orange-500"
                                data-test="logout-confirm"
                            >
                                {{ __('Ya, Keluar') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>


        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        <x-toast />

        @fluxScripts
    </body>
</html>
