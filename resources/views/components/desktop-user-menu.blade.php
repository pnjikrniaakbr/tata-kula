@php
    $user = auth()->user();
@endphp

<div class="w-full" data-test="sidebar-profile">
    <div x-show="wide" class="flex w-full items-center gap-2.5 rounded-xl border border-zinc-800 bg-zinc-900/90 p-2.5">
        <x-user-avatar :user="$user" size="size-9" class="shrink-0 rounded-full object-cover ring-2 ring-amber-500/50" />

        <div class="min-w-0 flex-1 overflow-hidden">
            <p class="truncate text-sm font-semibold text-zinc-100">{{ $user->name }}</p>
            <p class="truncate text-xs text-amber-400">{{ $user->role->label() }}</p>
        </div>

        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
            @csrf
            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('open-logout-modal'))"
                title="{{ __('Keluar') }}"
                aria-label="{{ __('Logout') }}"
                class="shrink-0 inline-flex size-9 cursor-pointer items-center justify-center rounded-lg border border-zinc-700/80 bg-zinc-800/80 text-zinc-300 transition hover:border-rose-500/50 hover:bg-rose-500/15 hover:text-rose-300"
                data-test="logout-button"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><path d="m16 17 5-5-5-5" /><path d="M21 12H9" /></svg>
            </button>
        </form>
    </div>

    <div x-show="! wide" x-cloak class="mx-auto flex w-11 flex-col items-center gap-1.5 rounded-2xl border border-white/10 bg-white/[0.04] p-1.5">
        <x-user-avatar :user="$user" size="size-8" class="ring-2 ring-amber-500/50" />
        <span class="w-5 border-t border-white/10"></span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="button"
                @click="window.dispatchEvent(new CustomEvent('open-logout-modal'))"
                title="{{ __('Keluar') }}"
                aria-label="{{ __('Logout') }}"
                class="flex h-7 w-8 cursor-pointer items-center justify-center rounded-xl bg-white/[0.04] text-zinc-400 transition hover:bg-rose-500/20 hover:text-rose-400"
                data-test="logout-button-rail"
            >
                <svg class="size-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" /><path d="m16 17 5-5-5-5" /><path d="M21 12H9" /></svg>
            </button>
        </form>
    </div>
</div>
