<section class="mx-auto w-full max-w-7xl space-y-6 p-4 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Katalog Menu & Margin') }}</flux:heading>
            <flux:subheading>{{ __('Pantau HPP, margin laba, dan status ketersediaan setiap menu warung.') }}</flux:subheading>
        </div>

        <flux:button variant="primary" icon="plus" :href="route('menus.create')" wire:navigate data-test="menu-create">
            {{ __('Buat Menu Baru') }}
        </flux:button>
    </div>

    <livewire:dashboard.margin-alert-badge />

    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div class="flex-1">
            <div class="relative flex w-full items-center">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                </span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Cari nama menu...') }}"
                    class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
                    data-test="menu-search"
                >
            </div>
        </div>

        <div class="w-full sm:w-56">
            @php
                $menuCatOptions = ['' => __('Semua Kategori')];
                foreach ($this->categories as $c) {
                    $menuCatOptions[$c->value] = $c->label();
                }
            @endphp
            <x-glass-select
                wire:model.live="categoryFilter"
                :options="$menuCatOptions"
                placeholder="{{ __('Semua Kategori') }}"
                data-test="menu-filter-category"
            />
        </div>
    </div>

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
        @forelse ($this->menus as $menu)
            @php
                $thumbnail = $this->thumbnail($menu->image_url);
                $status = $menu->margin_status;
            @endphp
            <div
                wire:key="menu-{{ $menu->id }}"
                class="liquid-card flex flex-col overflow-hidden {{ $menu->is_active ? '' : 'opacity-60' }}"
                data-test="menu-card-{{ $menu->id }}"
            >
                <div class="flex items-center gap-3 p-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-lg border border-white/10 bg-white/5">
                        @if ($thumbnail)
                            <img src="{{ $thumbnail }}" alt="{{ $menu->name }}" class="h-full w-full object-cover" loading="lazy">
                        @else
                            <flux:icon name="photo" class="h-6 w-6 text-zinc-400" />
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <div class="truncate font-semibold text-zinc-100">{{ $menu->name }}</div>
                        <div class="font-mono text-xs uppercase text-zinc-300">{{ $menu->code }}</div>
                        <flux:badge size="sm" color="zinc" class="mt-1">{{ $menu->category->label() }}</flux:badge>
                    </div>
                </div>

                <dl class="space-y-2 border-t px-4 py-3 text-sm border-white/10">
                    <div class="flex items-start justify-between gap-4">
                        <div class="text-left">
                            <dt class="text-xs text-zinc-300">{{ __('Harga Jual') }}</dt>
                            <dd class="font-semibold text-zinc-100"><x-money :amount="$menu->selling_price" /></dd>
                        </div>
                        <div class="flex flex-col items-end text-right">
                            <dt class="text-xs text-zinc-300">{{ __('HPP') }}</dt>
                            <dd class="text-zinc-300"><x-money :amount="$menu->current_hpp" /></dd>
                        </div>
                    </div>
                    <div class="flex items-center justify-between">
                        <dt class="text-xs text-zinc-300">{{ __('Margin') }}</dt>
                        <dd class="flex items-center gap-2">
                            <span class="font-mono font-semibold tabular-nums text-zinc-100" data-test="menu-margin-{{ $menu->id }}">
                                {{ $menu->margin_percentage }}%
                            </span>
                            <span class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-semibold {{ $status->badgeClasses() }}">
                                {{ $status->label() }}
                            </span>
                        </dd>
                    </div>
                </dl>

                <div class="mt-auto flex items-center justify-between gap-2 border-t px-4 py-3 border-white/10">
                    <button
                        type="button"
                        role="switch"
                        aria-checked="{{ $menu->is_active ? 'true' : 'false' }}"
                        wire:click="toggleActive({{ $menu->id }})"
                        class="group inline-flex min-h-[40px] shrink-0 cursor-pointer items-center gap-2.5 rounded-full whitespace-nowrap focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-400/60"
                        data-test="menu-toggle-{{ $menu->id }}"
                    >
                        <span class="text-xs font-semibold {{ $menu->is_active ? 'text-emerald-400' : 'text-rose-400' }}">
                            {{ $menu->is_active ? __('Aktif') : __('Nonaktif') }}
                        </span>
                        <span class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full p-0.5 transition-colors duration-200 {{ $menu->is_active ? 'border border-emerald-300/40 bg-emerald-500 shadow-[0_0_14px_rgba(16,185,129,0.45)]' : 'border border-rose-300/40 bg-rose-500/85 shadow-[0_0_14px_rgba(244,63,94,0.35)]' }}">
                            <span class="inline-block size-[18px] transform rounded-full bg-white shadow-md transition-transform duration-200 {{ $menu->is_active ? 'translate-x-5' : 'translate-x-0.5' }}"></span>
                        </span>
                    </button>

                    <a
                        href="{{ route('menus.edit', $menu) }}"
                        wire:navigate
                        class="inline-flex shrink-0 cursor-pointer items-center justify-center min-h-[40px] gap-1.5 rounded-xl border border-amber-500/40 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold whitespace-nowrap text-amber-300 transition-all duration-200 hover:bg-amber-500 hover:text-zinc-950"
                        data-test="menu-edit-{{ $menu->id }}"
                    >
                        <flux:icon name="pencil-square" variant="micro" />
                        {{ __('Ubah Resep') }}
                    </a>
                </div>
            </div>
        @empty
            <div class="col-span-full rounded-xl border border-dashed py-10 text-center text-zinc-300 border-white/10 bg-zinc-900/40">
                {{ __('Belum ada menu yang cocok. Buat menu pertama Anda.') }}
            </div>
        @endforelse
    </div>
</section>
