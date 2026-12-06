@php
    $canSell = $this->canProcessSales;
    $portions = $this->availablePortions;
@endphp

<div
    class="grid min-h-[calc(100vh-4rem)] grid-cols-1 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_24rem] bg-zinc-950/60"
    data-test="cashier-terminal"
    x-data="{
        cart: $wire.$entangle('cart'),
        discount: $wire.$entangle('discountAmount'),
        paid: $wire.$entangle('amountPaid'),
        method: $wire.$entangle('paymentMethod'),
        payOpen: false,
        confirmReset: false,
        mobileCartOpen: false,
        canSell: @js($canSell),
        get items() { return Object.values(this.cart || {}); },
        get subtotal() { return this.items.reduce((sum, i) => sum + Number(i.unit_price) * Number(i.quantity), 0); },
        get discountValue() { return Math.min(Math.max(Number(this.discount) || 0, 0), this.subtotal); },
        get total() { return this.subtotal - this.discountValue; },
        get paidValue() { return Number(this.paid) || 0; },
        get change() { return this.method === 'CASH' ? Math.max(this.paidValue - this.total, 0) : 0; },
        get canPay() {
            return this.canSell && this.items.length > 0 && (this.method !== 'CASH' || this.paidValue >= this.total);
        },
        rupiah(value) { return 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(value); },
        openPay() {
            if (!this.canSell || this.items.length === 0) { return; }
            this.payOpen = true;
            this.$nextTick(() => this.$refs.cashInput && this.$refs.cashInput.focus());
        },
        cycleMethod() {
            const order = ['CASH', 'QRIS', 'TRANSFER'];
            this.method = order[(order.indexOf(this.method) + 1) % order.length];
        },
        quickCash(value) { this.paid = String(value); },
        moveFocus(step) {
            const cards = Array.from(this.$root.querySelectorAll('[data-menu-card]'));
            if (cards.length === 0) { return; }
            const current = cards.indexOf(document.activeElement);
            const next = current === -1 ? 0 : (current + step + cards.length) % cards.length;
            cards[next].focus();
        },
        handleEscape() {
            if (this.payOpen) { this.payOpen = false; return; }
            if (this.mobileCartOpen) { this.mobileCartOpen = false; return; }
            if (this.confirmReset) { this.confirmReset = false; return; }
            if (this.canSell && this.items.length > 0) { this.confirmReset = true; }
        },
    }"
    x-on:keydown.f2.window.prevent="$refs.search.focus(); $refs.search.select()"
    x-on:keydown.f4.window.prevent="openPay()"
    x-on:keydown.f8.window.prevent="cycleMethod()"
    x-on:keydown.f9.window.prevent="$wire.reprint()"
    x-on:keydown.escape.window="handleEscape()"
    x-on:keydown.arrow-down.prevent="moveFocus(1)"
    x-on:keydown.arrow-up.prevent="moveFocus(-1)"
    x-on:order-finalized.window="payOpen = false; confirmReset = false; mobileCartOpen = false"
>
    {{-- PANEL KIRI: KATALOG (65%) --}}
    <section class="flex min-w-0 flex-col gap-4 p-3 sm:p-4 lg:p-6 pb-28 lg:pb-6" aria-label="{{ __('Katalog menu') }}">
        <div class="mb-1 flex items-center gap-3">
            <div class="flex-1">
                <div class="relative flex w-full items-center">
                    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                    </span>
                    <input
                        x-ref="search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ __('Cari menu...') }}"
                        class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
                        data-test="pos-search"
                    >
                </div>
            </div>

            <div class="relative shrink-0" x-data="{ openFilter: false }" @click.outside="openFilter = false" data-test="pos-filter">
                <button
                    type="button"
                    @click="openFilter = !openFilter"
                    aria-haspopup="true"
                    x-bind:aria-expanded="openFilter"
                    class="inline-flex h-11 cursor-pointer items-center gap-2 rounded-2xl border border-white/15 bg-white/[0.06] px-4 py-2.5 text-sm font-semibold text-zinc-100 transition hover:bg-white/[0.12]"
                    data-test="pos-filter-trigger"
                >
                    <svg class="size-4 text-zinc-300" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 3H2l8 9.46V19l4 2v-8.54L22 3z" /></svg>
                    <span>{{ __('Filter') }}</span>
                    @if (count($selectedCategories) > 0)
                        <span class="rounded-full border border-amber-500/35 bg-amber-500/20 px-2 py-0.5 text-xs font-bold text-amber-300" data-test="pos-filter-count">{{ count($selectedCategories) }}</span>
                    @endif
                    <svg class="size-4 text-zinc-400 transition-transform duration-200" x-bind:class="openFilter ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6" /></svg>
                </button>

                <div
                    x-show="openFilter"
                    x-cloak
                    x-transition
                    @click.stop
                    class="absolute right-0 z-30 mt-2 w-64 rounded-2xl border border-white/15 bg-[#121215] p-3 shadow-[0_20px_50px_rgba(0,0,0,0.9)]"
                    role="group"
                    aria-label="{{ __('Filter kategori') }}"
                >
                    <div class="mb-2 flex items-center justify-between">
                        <span class="text-xs font-semibold tracking-wider text-zinc-300 uppercase">{{ __('Kategori Menu') }}</span>
                        <button
                            type="button"
                            wire:click="resetFilters"
                            @disabled(count($selectedCategories) === 0)
                            class="rounded-lg px-2 py-0.5 text-xs font-semibold transition {{ count($selectedCategories) > 0 ? 'cursor-pointer text-amber-300 hover:bg-amber-500/15' : 'cursor-not-allowed text-zinc-600' }}"
                            data-test="pos-filter-reset"
                        >
                            {{ __('Reset') }}
                        </button>
                    </div>

                    <div class="space-y-0.5">
                        @foreach ($this->categories as $categoryOption)
                            <label
                                wire:key="pos-category-{{ $categoryOption->value }}"
                                class="flex cursor-pointer items-center gap-3 rounded-xl px-3 py-2 text-sm transition {{ in_array($categoryOption->value, $selectedCategories, true) ? 'bg-amber-500/15 font-semibold text-amber-300' : 'text-zinc-200 hover:bg-white/[0.06]' }}"
                            >
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedCategories"
                                    value="{{ $categoryOption->value }}"
                                    class="size-4 cursor-pointer rounded border-white/25 bg-zinc-900 text-amber-500 accent-amber-500 focus:ring-amber-400/50"
                                    data-test="pos-category-{{ $categoryOption->value }}"
                                >
                                <span>{{ $categoryOption->label() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        {{-- Filter Kategori Cepat (Horizontal Scroll di HP) --}}
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar flex-nowrap pb-1 -mx-1 px-1" role="tablist" aria-label="{{ __('Filter cepat kategori') }}">
            <button
                type="button"
                wire:click="resetFilters"
                class="inline-flex min-h-[36px] cursor-pointer items-center rounded-full px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-all {{ count($selectedCategories) === 0 ? 'bg-amber-500 text-zinc-950 font-bold shadow-[0_0_12px_rgba(245,158,11,0.4)]' : 'border border-white/10 bg-white/5 text-zinc-300 hover:bg-white/10 hover:text-white' }}"
            >
                {{ __('Semua') }}
            </button>
            @foreach ($this->categories as $categoryOption)
                @php $isCatActive = in_array($categoryOption->value, $selectedCategories, true); @endphp
                <button
                    type="button"
                    wire:click="$set('selectedCategories', {{ $isCatActive ? '[]' : '[\'' . $categoryOption->value . '\']' }})"
                    class="inline-flex min-h-[36px] cursor-pointer items-center rounded-full px-3.5 py-1.5 text-xs font-semibold whitespace-nowrap transition-all {{ $isCatActive ? 'bg-amber-500 text-zinc-950 font-bold shadow-[0_0_12px_rgba(245,158,11,0.4)]' : 'border border-white/10 bg-white/5 text-zinc-300 hover:bg-white/10 hover:text-white' }}"
                >
                    {{ $categoryOption->label() }}
                </button>
            @endforeach
        </div>

        @unless ($canSell)
            <div class="rounded-xl border border-amber-300 bg-amber-500/10 px-4 py-3 text-sm text-amber-200" data-test="pos-readonly-notice">
                {{ __('Mode baca-saja: Anda dapat melihat katalog, tetapi tidak dapat memproses penjualan.') }}
            </div>
        @endunless

        {{-- Skeleton saat mencari / memfilter --}}
        <div
            wire:loading.grid
            wire:target="search,selectedCategories,resetFilters"
            class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3"
            data-test="pos-skeleton"
        >
            @foreach (range(1, 8) as $placeholder)
                <div class="h-32 animate-pulse liquid-card p-4" wire:key="skeleton-{{ $placeholder }}">
                    <div class="h-4 w-3/4 rounded-md bg-white/10"></div>
                    <div class="mt-3 h-4 w-1/2 rounded-md bg-white/10"></div>
                    <div class="mt-6 h-3 w-1/3 rounded-md bg-white/5"></div>
                </div>
            @endforeach
        </div>

        <div
            wire:loading.remove
            wire:target="search,selectedCategories,resetFilters"
            class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-3 xl:grid-cols-4 gap-2.5 sm:gap-3"
            data-test="pos-menu-grid"
        >
            @forelse ($this->menus as $menu)
                @php
                    $stock = $portions[$menu->id] ?? null;
                    $thumbnail = $this->thumbnail($menu->image_url);
                @endphp
                <button
                    type="button"
                    wire:key="pos-menu-{{ $menu->id }}"
                    wire:click="addToCart({{ $menu->id }})"
                    data-menu-card
                    data-test="pos-menu-{{ $menu->id }}"
                    @disabled(! $canSell)
                    class="liquid-glass flex min-h-[110px] sm:min-h-32 flex-col justify-between rounded-2xl p-3 sm:p-4 text-left transition hover:border-amber-500/40 focus:outline-none focus-visible:ring-2 focus-visible:ring-amber-500 disabled:cursor-not-allowed disabled:opacity-60 cursor-pointer"
                >
                    <div class="mb-3 flex items-start gap-3">
                        @if ($thumbnail)
                            <img src="{{ $thumbnail }}" alt="" class="size-10 sm:size-12 shrink-0 rounded-lg object-cover" loading="lazy">
                        @endif
                        <span class="line-clamp-2 text-xs sm:text-sm leading-snug font-semibold text-white">{{ $menu->name }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-1.5 sm:gap-2 border-t border-white/10 pt-2 sm:pt-2.5">
                        <x-money :amount="$menu->selling_price" class="text-xs sm:text-sm font-bold whitespace-nowrap text-amber-400" />
                        @if ($stock === null)
                            <span class="shrink-0 rounded-full border border-white/15 bg-white/5 px-2 py-0.5 text-[10px] sm:text-[11px] font-medium whitespace-nowrap text-zinc-300">{{ __('Tanpa resep') }}</span>
                        @elseif ($stock <= 0)
                            <span class="shrink-0 rounded-full border border-rose-500/30 bg-rose-500/15 px-2 py-0.5 text-[10px] sm:text-[11px] font-medium whitespace-nowrap text-rose-300">{{ __('Stok: habis') }}</span>
                        @elseif ($stock <= 5)
                            <span class="shrink-0 rounded-full border border-amber-500/30 bg-amber-500/15 px-2 py-0.5 text-[10px] sm:text-[11px] font-medium whitespace-nowrap text-amber-300">{{ __('Stok: :n', ['n' => $stock]) }}</span>
                        @else
                            <span class="shrink-0 rounded-full border border-emerald-500/30 bg-emerald-500/15 px-2 py-0.5 text-[10px] sm:text-[11px] font-medium whitespace-nowrap text-emerald-300">{{ __('Stok: :n', ['n' => $stock]) }}</span>
                        @endif
                    </div>
                </button>
            @empty
                <div class="col-span-full rounded-xl border border-dashed border-white/15 bg-zinc-900/40 p-8 text-center text-zinc-300" data-test="pos-empty">
                    {{ __('Menu tidak ditemukan.') }}
                </div>
            @endforelse
        </div>
    </section>

    {{-- Sticky Bottom Checkout Bar (< lg) --}}
    <div
        class="fixed bottom-0 inset-x-0 z-40 lg:hidden border-t border-white/15 bg-[#121215]/95 p-3 backdrop-blur-xl shadow-[0_-10px_25px_rgba(0,0,0,0.7)]"
        x-show="items.length > 0"
        x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="translate-y-full opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="translate-y-full opacity-0"
    >
        <div class="flex items-center justify-between gap-3">
            <div class="min-w-0">
                <span class="text-xs text-zinc-400 block"><span class="font-bold text-white font-mono" x-text="items.reduce((sum, i) => sum + Number(i.quantity), 0)"></span> item terpilih</span>
                <span class="font-mono text-lg font-bold text-emerald-400 tabular-nums truncate block" x-text="rupiah(total)"></span>
            </div>
            <button
                type="button"
                @click="mobileCartOpen = true"
                class="inline-flex min-h-[44px] cursor-pointer items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-amber-500 to-orange-500 px-4 py-2.5 text-sm font-bold text-white shadow-[0_0_15px_rgba(245,158,11,0.4)] transition hover:opacity-95"
                data-test="pos-mobile-cart-toggle"
            >
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2.05 2.05h2l2.66 12.42a2 2 0 0 0 2 1.58h9.78a2 2 0 0 0 1.95-1.57l1.65-7.43H5.12"/></svg>
                <span>{{ __('Lihat Keranjang / Bayar') }}</span>
            </button>
        </div>
    </div>

    {{-- Backdrop Drawer Keranjang Mobile (< lg) --}}
    <div
        x-show="mobileCartOpen"
        x-cloak
        x-transition.opacity.duration.200ms
        @click="mobileCartOpen = false"
        class="fixed inset-0 z-40 bg-black/75 backdrop-blur-sm lg:hidden"
    ></div>

    {{-- PANEL KANAN: KERANJANG (35%) --}}
    <aside
        class="border-l border-white/10 bg-[#121215] lg:bg-zinc-900/40 shadow-xl max-lg:fixed max-lg:inset-y-0 max-lg:right-0 max-lg:z-50 max-lg:w-full max-lg:max-w-md lg:sticky lg:top-0 lg:h-[calc(100vh-4rem)] flex flex-col"
        x-bind:class="mobileCartOpen ? 'flex' : 'hidden lg:flex'"
        aria-label="{{ __('Keranjang kasir') }}"
    >
        <div class="space-y-3 border-b border-white/10 p-4">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        class="lg:hidden inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-white/5 text-zinc-300 hover:bg-white/10 hover:text-white"
                        @click="mobileCartOpen = false"
                        aria-label="{{ __('Tutup keranjang') }}"
                    >
                        ✕
                    </button>
                    <h2 class="text-lg font-bold text-white">{{ __('Keranjang Kasir') }}</h2>
                </div>
                <button
                    type="button"
                    class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-rose-500/45 bg-rose-500/15 px-3 py-1.5 text-xs font-semibold text-rose-300 transition hover:bg-rose-500/25 hover:text-white disabled:cursor-not-allowed disabled:opacity-40"
                    x-on:click="confirmReset = true"
                    x-bind:disabled="!canSell || items.length === 0"
                    data-test="pos-reset"
                >
                    {{ __('Kosongkan') }}
                </button>
            </div>

            <div class="grid grid-cols-2 gap-2" role="group" aria-label="{{ __('Tipe pesanan') }}">
                @foreach ([\App\Enums\OrderType::DINE_IN, \App\Enums\OrderType::TAKEAWAY] as $type)
                    <button
                        type="button"
                        wire:key="order-type-{{ $type->value }}"
                        wire:click="$set('orderType', '{{ $type->value }}')"
                        @disabled(! $canSell)
                        class="min-h-12 rounded-xl text-sm font-semibold transition-colors disabled:opacity-60 {{ $orderType === $type->value ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'border border-white/10 bg-zinc-900/40 text-white/80 hover:text-white hover:bg-white/[0.08]' }}"
                        data-test="pos-type-{{ $type->value }}"
                    >
                        {{ $type->label() }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex-1 space-y-3 overflow-y-auto p-4" data-test="pos-cart">
            @forelse ($cart as $menuId => $line)
                <div wire:key="cart-{{ $menuId }}" class="rounded-xl border border-white/10 p-3" data-test="cart-line-{{ $menuId }}">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="truncate font-semibold text-zinc-100">{{ $line['name'] }}</div>
                            <x-money :amount="$line['unit_price']" class="text-xs text-zinc-300" />
                        </div>
                        <x-money :amount="bcmul($line['unit_price'], (string) $line['quantity'], 2)" class="font-bold text-white" />
                    </div>

                    <div class="mt-2 flex items-center gap-2">
                        <button type="button" wire:click="decrementQuantity({{ $menuId }})" @disabled(! $canSell) class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/10 text-xl font-bold hover:bg-white/5 disabled:opacity-40" aria-label="{{ __('Kurangi') }}" data-test="cart-dec-{{ $menuId }}">−</button>
                        <span class="min-w-10 text-center font-mono text-lg font-bold tabular-nums" data-test="cart-qty-{{ $menuId }}">{{ $line['quantity'] }}</span>
                        <button type="button" wire:click="incrementQuantity({{ $menuId }})" @disabled(! $canSell) class="flex h-12 w-12 items-center justify-center rounded-xl border border-white/10 text-xl font-bold hover:bg-white/5 disabled:opacity-40" aria-label="{{ __('Tambah') }}" data-test="cart-inc-{{ $menuId }}">+</button>
                        <button type="button" wire:click="removeFromCart({{ $menuId }})" @disabled(! $canSell) class="btn-close-modal ml-auto flex size-12 cursor-pointer items-center justify-center rounded-xl border border-rose-500/45 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white disabled:cursor-not-allowed disabled:opacity-40" aria-label="{{ __('Hapus') }}" data-test="cart-remove-{{ $menuId }}">✕</button>
                    </div>

                    <input
                        type="text"
                        value="{{ $line['notes'] }}"
                        maxlength="255"
                        placeholder="{{ __('Catatan (mis. sambal terpisah)') }}"
                        @disabled(! $canSell)
                        wire:change="updateItemNotes({{ $menuId }}, $event.target.value)"
                        class="mt-2 min-h-12 w-full rounded-xl border border-white/10 px-3 text-sm placeholder:text-zinc-400 focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600 disabled:bg-slate-50"
                        data-test="cart-notes-{{ $menuId }}"
                    >
                </div>
            @empty
                <p class="py-10 text-center text-sm text-zinc-300" data-test="cart-empty">{{ __('Keranjang masih kosong. Pilih menu di sebelah kiri.') }}</p>
            @endforelse
        </div>

        <div class="space-y-2 border-t border-white/10 bg-white/5 p-4">
            <div class="flex items-center justify-between text-sm text-zinc-300">
                <span>{{ __('Subtotal') }}</span>
                <span class="font-mono tabular-nums" x-text="rupiah(subtotal)" data-test="pos-subtotal"></span>
            </div>
            <div class="flex items-center justify-between gap-3 text-sm text-zinc-300">
                <label for="pos-discount">{{ __('Diskon') }}</label>
                <input
                    id="pos-discount"
                    type="text"
                    inputmode="numeric"
                    x-model="discount"
                    x-bind:disabled="!canSell"
                    class="min-h-12 w-36 rounded-xl border border-white/10 px-3 text-right font-mono tabular-nums focus:border-amber-600 focus:outline-none focus:ring-1 focus:ring-amber-600"
                    data-test="pos-discount"
                >
            </div>
            <div class="flex items-center justify-between border-t border-white/10 pt-2">
                <span class="text-sm font-semibold uppercase tracking-wider text-zinc-300">{{ __('Total Akhir') }}</span>
                <span class="font-mono text-3xl font-extrabold tabular-nums text-emerald-400" x-text="rupiah(total)" data-test="pos-total"></span>
            </div>

            <x-primary-button size="lg"
                x-on:click="openPay()"
                x-bind:disabled="!canSell || items.length === 0"
                data-test="pos-pay"
            >
                {{ __('Bayar & Cetak Struk') }}
            </x-primary-button>
        </div>
    </aside>

    {{-- MODAL BAYAR --}}
    <div
        x-show="payOpen"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
        role="dialog"
        aria-modal="true"
        aria-label="{{ __('Pembayaran') }}"
        data-test="pos-pay-modal"
    >
        <div class="relative z-10 w-[95vw] sm:w-full max-w-md max-h-[85vh] overflow-y-auto space-y-4 rounded-3xl border border-white/15 bg-[#111114] p-5 sm:p-6 shadow-[0_25px_70px_rgba(0,0,0,0.95)]" x-on:click.outside="payOpen = false">
            <div class="flex items-center justify-between">
                <h3 class="text-lg font-bold text-white">{{ __('Pembayaran') }}</h3>
                <button type="button" class="btn-close-modal inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-500/45 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white" x-on:click="payOpen = false" aria-label="{{ __('Tutup') }}">✕</button>
            </div>

            <div class="flex items-center justify-between">
                <span class="text-sm text-zinc-300">{{ __('Total tagihan') }}</span>
                <span class="font-mono text-3xl font-extrabold tabular-nums text-emerald-400" x-text="rupiah(total)"></span>
            </div>

            <div class="grid grid-cols-3 gap-2" role="group" aria-label="{{ __('Metode pembayaran') }}">
                @foreach (\App\Enums\PaymentMethod::cases() as $paymentOption)
                    <button
                        type="button"
                        wire:key="method-{{ $paymentOption->value }}"
                        x-on:click="method = '{{ $paymentOption->value }}'"
                        x-bind:class="method === '{{ $paymentOption->value }}' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'border border-white/10 bg-zinc-900 text-white/80 hover:text-white hover:bg-white/[0.08]'"
                        class="min-h-12 rounded-xl text-sm font-semibold"
                        data-test="pos-method-{{ $paymentOption->value }}"
                    >
                        {{ $paymentOption->label() }}
                    </button>
                @endforeach
            </div>

            <div x-show="method === 'CASH'" class="space-y-2">
                <label for="pos-cash" class="text-xs font-semibold uppercase tracking-wider text-zinc-300">{{ __('Uang diterima') }}</label>
                <input
                    id="pos-cash"
                    x-ref="cashInput"
                    type="text"
                    inputmode="numeric"
                    x-model="paid"
                    x-on:keydown.enter.prevent="canPay && $wire.finalize()"
                    class="min-h-12 w-full rounded-xl border border-white/15 bg-zinc-950 px-3 text-right font-mono text-2xl font-bold text-white tabular-nums focus:border-amber-400/80 focus:outline-none focus:ring-1 focus:ring-amber-400/50"
                    data-test="pos-cash-input"
                >
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="min-h-12 rounded-xl border border-white/10 px-3 text-sm font-semibold hover:bg-amber-500/10" x-on:click="quickCash(Math.ceil(total))">{{ __('Uang pas') }}</button>
                    @foreach ([20000, 50000, 100000] as $nominal)
                        <button type="button" wire:key="quick-{{ $nominal }}" class="min-h-12 rounded-xl border border-white/10 px-3 font-mono text-sm font-semibold tabular-nums hover:bg-amber-500/10" x-on:click="quickCash({{ $nominal }})">{{ number_format($nominal, 0, ',', '.') }}</button>
                    @endforeach
                </div>
                <div class="flex items-center justify-between rounded-xl bg-emerald-500/10 px-3 py-2">
                    <span class="text-sm font-semibold text-emerald-300">{{ __('Kembalian') }}</span>
                    <span class="font-mono text-2xl font-extrabold tabular-nums text-emerald-300" x-text="rupiah(change)" data-test="pos-change"></span>
                </div>
            </div>

            @error('amount_paid') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
            @error('discount_amount') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
            @error('items') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror
            @error('cart') <p class="text-sm text-rose-400">{{ $message }}</p> @enderror

            <x-primary-button size="lg"
                x-on:click="$wire.finalize()"
                x-bind:disabled="!canPay"
                wire:loading.attr="disabled"
                wire:target="finalize"
                data-test="pos-finalize"
            >
                {{ __('Simpan & Cetak Struk') }}
            </x-primary-button>
        </div>
    </div>

    <livewire:pos.thermal-receipt-modal />

    {{-- KONFIRMASI KOSONGKAN KERANJANG --}}
    <div
        x-show="confirmReset"
        x-cloak
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/80 p-4 backdrop-blur-sm"
        role="alertdialog"
        aria-modal="true"
        data-test="pos-reset-modal"
    >
        <div class="relative z-10 w-[95vw] sm:w-full max-w-sm max-h-[85vh] overflow-y-auto space-y-4 rounded-3xl border border-white/15 bg-[#111114] p-5 sm:p-6 shadow-[0_25px_70px_rgba(0,0,0,0.95)]">
            <p class="font-semibold text-white">{{ __('Batalkan transaksi dan kosongkan keranjang?') }}</p>
            <div class="grid grid-cols-2 gap-2">
                <button type="button" class="min-h-12 rounded-xl border border-white/10 font-semibold hover:bg-white/5" x-on:click="confirmReset = false">{{ __('Kembali') }}</button>
                <button type="button" class="min-h-12 rounded-xl bg-rose-600 font-semibold text-white hover:bg-rose-700" x-on:click="$wire.resetCart(); confirmReset = false" data-test="pos-reset-confirm">{{ __('Ya, kosongkan') }}</button>
            </div>
        </div>
    </div>
</div>
