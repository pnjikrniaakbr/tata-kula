@php
    $settingsTabs = [
        ['route' => 'profile.edit', 'label' => __('Profile'), 'icon' => 'user'],
        ['route' => 'security.edit', 'label' => __('Security'), 'icon' => 'shield-check'],
    ];
    $currentUser = auth()->user();
@endphp

<div class="flex items-start gap-6 max-md:flex-col">
    <nav
        aria-label="{{ __('Settings') }}"
        class="liquid-glass rounded-3xl flex w-full gap-1 p-2 max-md:overflow-x-auto md:w-[230px] md:flex-col md:shrink-0 md:rounded-3xl"
    >
        @foreach ($settingsTabs as $tab)
            @php($isActive = request()->routeIs($tab['route']))
            <a
                href="{{ route($tab['route']) }}"
                wire:navigate
                wire:key="settings-tab-{{ $tab['route'] }}"
                @if ($isActive) aria-current="page" @endif
                @class([
                    'flex items-center gap-2.5 rounded-xl border px-3.5 py-2.5 text-sm whitespace-nowrap transition',
                    'border-amber-500/30 bg-amber-500/20 font-semibold text-amber-300 shadow-[0_0_18px_rgba(245,158,11,0.15)]' => $isActive,
                    'border-transparent font-medium text-zinc-300 hover:bg-white/5 hover:text-white' => ! $isActive,
                ])
            >
                <flux:icon :name="$tab['icon']" variant="outline" class="size-4" />
                {{ $tab['label'] }}
            </a>
        @endforeach
    </nav>

    <div class="liquid-glass rounded-3xl w-full flex-1 self-stretch p-6 sm:p-8">
        @if ($currentUser)
            <div class="mb-8 flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 p-4" data-test="settings-user-summary">
                <x-user-avatar :user="$currentUser" size="size-14" class="shadow-[0_0_25px_rgba(245,158,11,0.4)]" />
                <div class="min-w-0 flex-1">
                    <p class="truncate text-base font-bold text-white">{{ $currentUser->name }}</p>
                    <p class="truncate text-sm text-zinc-300">{{ $currentUser->email }}</p>
                </div>
                <span class="shrink-0 rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 text-xs font-semibold tracking-wider text-amber-300 uppercase">
                    {{ $currentUser->role->label() }}
                </span>
            </div>
        @endif

        <flux:heading size="lg" class="!text-white">{{ $heading ?? '' }}</flux:heading>
        <flux:subheading class="!text-zinc-300">{{ $subheading ?? '' }}</flux:subheading>

        <div class="mt-6 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
