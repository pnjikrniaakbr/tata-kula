<div class="liquid-card px-4 py-2.5 2xl:px-5 2xl:py-3.5" data-test="margin-alert-badge">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <flux:heading>{{ __('Peringatan Margin Menu') }}</flux:heading>
            <flux:text class="text-xs">{{ __('Menu aktif dengan margin di bawah target.') }}</flux:text>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <span
                class="inline-flex items-center rounded-md px-2 py-1 font-mono text-xs font-semibold tabular-nums {{ \App\Enums\MarginStatus::DANGER->badgeClasses() }}"
                data-test="margin-alert-danger"
            >
                {{ __('Bahaya') }}: {{ $this->alerts["danger"] }}
            </span>
            <span
                class="inline-flex items-center rounded-md px-2 py-1 font-mono text-xs font-semibold tabular-nums {{ \App\Enums\MarginStatus::WARNING->badgeClasses() }}"
                data-test="margin-alert-warning"
            >
                {{ __('Waspada') }}: {{ $this->alerts["warning"] }}
            </span>
        </div>
    </div>

    @if ($this->alerts["total"] === 0)
        <p class="mt-3 text-sm text-emerald-400" data-test="margin-alert-empty">
            {{ __('Semua menu aktif memiliki margin sehat.') }}
        </p>
    @else
        <div class="mt-3">
            <button
                type="button"
                wire:click="toggleList"
                data-test="margin-alert-toggle"
                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-500/35 bg-amber-500/10 px-3.5 py-1.5 text-xs font-medium text-amber-300 transition hover:border-amber-400/60 hover:bg-amber-500/20 hover:text-amber-200"
            >
                <span>{{ $isOpen ? __('Sembunyikan daftar') : __('Lihat daftar menu') }}</span>
                <svg class="h-3.5 w-3.5 shrink-0 transition-transform {{ $isOpen ? 'rotate-90' : '' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                </svg>
            </button>
        </div>

        @if ($isOpen)
            <ul class="mt-2 divide-y text-sm divide-white/10" data-test="margin-alert-list">
                @foreach ($this->alerts["menus"] as $menu)
                    <li wire:key="margin-alert-{{ $menu->id }}" class="flex items-center justify-between gap-3 py-2">
                        <span class="truncate text-zinc-100">{{ $menu->name }}</span>
                        <span class="flex shrink-0 items-center gap-2">
                            <span class="font-mono tabular-nums text-zinc-300">{{ $menu->margin_percentage }}%</span>
                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $menu->margin_status->badgeClasses() }}">
                                {{ $menu->margin_status->label() }}
                            </span>
                        </span>
                    </li>
                @endforeach
            </ul>
        @endif
    @endif
</div>
