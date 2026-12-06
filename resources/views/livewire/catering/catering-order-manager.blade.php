<section class="mx-auto w-full max-w-7xl space-y-6 p-4 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Jadwal & Pesanan Katering') }}</flux:heading>
            <flux:subheading>{{ __('Kelola pemesanan katering, jadwal pengantaran, dan alur produksi dapur.') }}</flux:subheading>
        </div>

        @can('manage-catering')
            <flux:button variant="primary" icon="plus" wire:click="openOrderModal" data-test="catering-create-btn">
                {{ __('Pesan Katering Baru') }}
            </flux:button>
        @endcan
    </div>

    <!-- Filter & Pencarian -->
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <div class="relative flex w-full items-center">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
            </span>
            <input
                type="search"
                wire:model.live.debounce.300ms="search"
                placeholder="{{ __('Cari nomor invoice, pelanggan, WhatsApp...') }}"
                class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
            >
        </div>

        <x-glass-select
            wire:model.live="productionStatus"
            :options="[
                '' => __('Semua Status Dapur'),
                'PENDING' => __('Menunggu (PENDING)'),
                'PREPARING' => __('Sedang Dimasak (PREPARING)'),
                'DELIVERED' => __('Telah Diantar (DELIVERED)'),
            ]"
            placeholder="{{ __('Semua Status Dapur') }}"
        />

        <x-glass-select
            wire:model.live="receivableStatus"
            :options="[
                '' => __('Semua Status Tagihan'),
                'PAID' => __('Lunas (PAID)'),
                'PARTIAL' => __('Uang Muka / Sebagian (PARTIAL)'),
                'UNPAID' => __('Belum Bayar (UNPAID)'),
                'OVERDUE' => __('Jatuh Tempo (OVERDUE)'),
            ]"
            placeholder="{{ __('Semua Status Tagihan') }}"
        />
    </div>

    <!-- Tabel Daftar Pesanan Katering (Desktop) -->
    <div class="hidden md:block w-full overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
        <flux:table class="w-full table-fixed">
            <flux:table.columns>
                <flux:table.column class="w-[16%] !px-2 !py-2.5 !text-xs text-left">{{ __('Invoice & Jadwal') }}</flux:table.column>
                <flux:table.column align="center" class="w-[23%] !px-2 !py-2.5 !text-xs text-center">{{ __('Pelanggan & Lokasi') }}</flux:table.column>
                <flux:table.column align="center" class="w-[18%] !px-2 !py-2.5 !text-xs text-center">{{ __('Pesanan') }}</flux:table.column>
                <flux:table.column align="center" class="w-[16%] !px-2 !py-2.5 !text-xs text-center">{{ __('Tagihan & Pembayaran') }}</flux:table.column>
                <flux:table.column align="center" class="w-[12%] !px-2 !py-2.5 !text-xs text-center">{{ __('Status Dapur') }}</flux:table.column>
                <flux:table.column align="center" class="w-[15%] !px-2 !py-2.5 !text-xs text-center">{{ __('Aksi') }}</flux:table.column>
            </flux:table.columns>

            <flux:table.rows>
                @forelse ($orders as $catering)
                    @php
                        $recStatus = $catering->receivableStatus();
                        $recBadgeColor = match ($recStatus) {
                            \App\Enums\ReceivableStatus::PAID => 'emerald',
                            \App\Enums\ReceivableStatus::PARTIAL => 'amber',
                            \App\Enums\ReceivableStatus::OVERDUE => 'rose',
                            \App\Enums\ReceivableStatus::UNPAID => 'zinc',
                        };

                        $prodBadgeColor = match ($catering->production_status) {
                            \App\Enums\ProductionStatus::PENDING => 'zinc',
                            \App\Enums\ProductionStatus::PREPARING => 'indigo',
                            \App\Enums\ProductionStatus::DELIVERED => 'emerald',
                        };

                        $hasDebt = bccomp($catering->remaining_balance, '0.00', 2) > 0;
                        $locationDetails = collect([$catering->customer->company_name, $catering->delivery_address])->filter()->implode(' • ');
                        $menuNames = $catering->order->items->map(fn ($item) => $item->menu->name)->unique()->implode(', ');
                        $menuDetails = $catering->order->items->map(fn ($item) => (int) $item->quantity . 'x ' . $item->menu->name)->implode(', ');
                    @endphp
                    <flux:table.row :key="$catering->id" wire:key="cat-order-{{ $catering->id }}">
                        <!-- Kolom 1 — INVOICE & JADWAL (text-left) -->
                        <flux:table.cell class="!px-2 !py-2.5 text-left overflow-hidden">
                            <div>
                                <a
                                    href="{{ route('documents.catering-invoice', $catering->id) }}"
                                    target="_blank"
                                    data-test="invoice-pdf-{{ $catering->id }}"
                                    class="font-mono text-xs font-semibold text-amber-400 hover:text-amber-300 hover:underline"
                                >
                                    {{ $catering->order->invoice_number }}
                                </a>
                                <div class="text-xs text-zinc-400">
                                    <span class="font-mono tabular-nums">{{ $catering->event_date->format('d M Y') }}</span>
                                    <span class="text-zinc-600">•</span>
                                    <span class="font-mono tabular-nums">{{ substr($catering->delivery_time, 0, 5) }} WIB</span>
                                </div>
                            </div>
                        </flux:table.cell>

                        <!-- Kolom 2 — PELANGGAN & LOKASI (text-center) -->
                        <flux:table.cell align="center" class="!px-2 !py-2.5 overflow-hidden text-center">
                            <div class="min-w-0">
                                <div class="mx-auto block max-w-[220px] xl:max-w-[250px] truncate font-medium text-sm text-zinc-100" title="{{ $catering->customer->name }}">
                                    {{ $catering->customer->name }}
                                </div>
                                <div class="mx-auto block max-w-[220px] xl:max-w-[250px] truncate text-xs text-zinc-400" title="{{ $locationDetails }}">
                                    {{ $locationDetails }}
                                </div>
                            </div>
                        </flux:table.cell>

                        <!-- Kolom 3 — PESANAN (text-center) -->
                        <flux:table.cell align="center" class="!px-2 !py-2.5 overflow-hidden text-center">
                            <div class="min-w-0">
                                <div class="font-medium text-sm text-zinc-100 font-mono tabular-nums">
                                    {{ (int) $catering->total_pax }} Pax
                                </div>
                                <div class="mx-auto block max-w-[180px] xl:max-w-[210px] truncate text-xs text-zinc-400" title="{{ $menuDetails }}">
                                    {{ $menuNames }}
                                </div>
                            </div>
                        </flux:table.cell>

                        <!-- Kolom 4 — TAGIHAN & PEMBAYARAN (text-center) -->
                        <flux:table.cell align="center" class="!px-2 !py-2.5 text-center">
                            <div class="flex flex-col items-center justify-center gap-1 text-center">
                                <div class="font-mono tabular-nums text-sm font-semibold {{ $hasDebt ? 'text-rose-400' : 'text-emerald-400' }}">
                                    @if ($hasDebt)
                                        <span>{{ __('Sisa') }} <x-money :amount="$catering->remaining_balance" /></span>
                                    @else
                                        <span>{{ __('Sisa') }} <x-money :amount="0" /></span>
                                    @endif
                                </div>
                                <div class="font-mono tabular-nums text-xs text-zinc-400">
                                    <span>{{ __('Total') }} <x-money :amount="$catering->order->final_amount" /></span>
                                </div>
                                <flux:badge size="sm" :color="$recBadgeColor">
                                    {{ $recStatus->label() }}
                                </flux:badge>
                            </div>
                        </flux:table.cell>

                        <!-- Kolom 5 — STATUS DAPUR (text-center) -->
                        <flux:table.cell align="center" class="!px-2 !py-2.5 text-center">
                            <flux:badge size="sm" :color="$prodBadgeColor">
                                {{ $catering->production_status->label() }}
                            </flux:badge>
                        </flux:table.cell>

                        <!-- Kolom 6 — AKSI (text-center) -->
                        <flux:table.cell align="center" class="!px-2 !py-2.5 text-center">
                            <div class="flex flex-col items-center justify-center gap-1.5 w-full">
                                @if ($catering->production_status === \App\Enums\ProductionStatus::PENDING)
                                    <button
                                        type="button"
                                        wire:click="advanceStatus({{ $catering->id }})"
                                        wire:confirm="{{ __('Mulai proses masak di dapur? Bahan baku resep akan dipotong otomatis dari stok.') }}"
                                        data-test="advance-preparing-{{ $catering->id }}"
                                        class="inline-flex w-full max-w-[112px] cursor-pointer items-center justify-center gap-1 rounded-lg border border-white/15 bg-white/10 px-2 py-1 text-xs font-semibold text-zinc-200 transition hover:bg-white/20 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                    >
                                        <flux:icon name="fire" variant="micro" />
                                        <span>{{ __('Mulai Masak') }}</span>
                                    </button>
                                @elseif ($catering->production_status === \App\Enums\ProductionStatus::PREPARING)
                                    <button
                                        type="button"
                                        wire:click="advanceStatus({{ $catering->id }})"
                                        wire:confirm="{{ __('Konfirmasi pesanan telah diantar ke pemesan?') }}"
                                        data-test="advance-delivered-{{ $catering->id }}"
                                        class="inline-flex w-full max-w-[112px] cursor-pointer items-center justify-center gap-1 rounded-lg border border-amber-500/40 bg-amber-500/20 px-2 py-1 text-xs font-semibold text-amber-300 transition hover:bg-amber-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                    >
                                        <flux:icon name="truck" variant="micro" />
                                        <span>{{ __('Kirim Pesanan') }}</span>
                                    </button>
                                @else
                                    <a
                                        href="{{ route('documents.catering-invoice', $catering->id) }}"
                                        target="_blank"
                                        class="inline-flex w-full max-w-[112px] cursor-pointer items-center justify-center gap-1 rounded-lg border border-sky-500/35 bg-sky-500/15 px-2 py-1 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                    >
                                        <flux:icon name="document-text" variant="micro" />
                                        <span>{{ __('Invoice') }}</span>
                                    </a>
                                @endif

                                @can('manage-receivables')
                                    @if ($hasDebt)
                                        <button
                                            type="button"
                                            wire:click="openPaymentModalFor({{ $catering->customer_id }}, {{ $catering->id }})"
                                            class="inline-flex w-full max-w-[112px] cursor-pointer items-center justify-center gap-1 rounded-lg border border-emerald-500/35 bg-emerald-500/15 px-2 py-1 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/25 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                            data-test="pay-order-{{ $catering->id }}"
                                        >
                                            <flux:icon name="banknotes" variant="micro" />
                                            <span>{{ __('Bayar') }}</span>
                                        </button>
                                    @elseif ($catering->production_status !== \App\Enums\ProductionStatus::DELIVERED)
                                        <a
                                            href="{{ route('documents.catering-invoice', $catering->id) }}"
                                            target="_blank"
                                            class="inline-flex w-full max-w-[112px] cursor-pointer items-center justify-center gap-1 rounded-lg border border-sky-500/35 bg-sky-500/15 px-2 py-1 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                        >
                                            <flux:icon name="document-text" variant="micro" />
                                            <span>{{ __('Invoice') }}</span>
                                        </a>
                                    @endif
                                @endcan
                            </div>
                        </flux:table.cell>
                    </flux:table.row>
                @empty
                    <flux:table.row>
                        <flux:table.cell colspan="6" class="text-center py-8 text-zinc-300">
                            {{ __('Belum ada data pesanan katering.') }}
                        </flux:table.cell>
                    </flux:table.row>
                @endforelse
            </flux:table.rows>
        </flux:table>
    </div>

    <!-- Mobile Card List (< 768px) -->
    <div class="block md:hidden space-y-3" data-test="catering-mobile-list">
        @forelse ($orders as $catering)
            @php
                $recStatus = $catering->receivableStatus();
                $recBadgeColor = match ($recStatus) {
                    \App\Enums\ReceivableStatus::PAID => 'emerald',
                    \App\Enums\ReceivableStatus::PARTIAL => 'amber',
                    \App\Enums\ReceivableStatus::OVERDUE => 'rose',
                    \App\Enums\ReceivableStatus::UNPAID => 'zinc',
                };

                $prodBadgeColor = match ($catering->production_status) {
                    \App\Enums\ProductionStatus::PENDING => 'zinc',
                    \App\Enums\ProductionStatus::PREPARING => 'indigo',
                    \App\Enums\ProductionStatus::DELIVERED => 'emerald',
                };

                $hasDebt = bccomp($catering->remaining_balance, '0.00', 2) > 0;
                $locationDetails = collect([$catering->customer->company_name, $catering->delivery_address])->filter()->implode(' • ');
                $menuNames = $catering->order->items->map(fn ($item) => $item->menu->name)->unique()->implode(', ');
            @endphp
            <div wire:key="cat-mobile-{{ $catering->id }}" class="liquid-card p-4 space-y-3">
                <div class="flex items-start justify-between gap-2 border-b border-white/10 pb-2.5">
                    <div>
                        <a
                            href="{{ route('documents.catering-invoice', $catering->id) }}"
                            target="_blank"
                            class="font-mono text-sm font-bold text-amber-400 hover:underline"
                        >
                            {{ $catering->order->invoice_number }}
                        </a>
                        <div class="text-xs text-zinc-400 mt-0.5">
                            <span class="font-mono tabular-nums">{{ $catering->event_date->format('d M Y') }}</span>
                            <span class="text-zinc-600">•</span>
                            <span class="font-mono tabular-nums">{{ substr($catering->delivery_time, 0, 5) }} WIB</span>
                        </div>
                    </div>
                    <flux:badge size="sm" :color="$prodBadgeColor">
                        {{ $catering->production_status->label() }}
                    </flux:badge>
                </div>

                <div class="space-y-1 text-xs">
                    <div class="font-semibold text-sm text-zinc-100">{{ $catering->customer->name }}</div>
                    @if ($locationDetails)
                        <div class="text-zinc-400 line-clamp-1">{{ $locationDetails }}</div>
                    @endif
                    <div class="pt-1 text-zinc-300">
                        <span class="font-mono font-bold text-white tabular-nums">{{ (int) $catering->total_pax }} Pax</span>
                        <span class="text-zinc-600">•</span>
                        <span class="text-zinc-400">{{ $menuNames }}</span>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-white/10 pt-2.5 text-xs">
                    <div>
                        <div class="font-mono tabular-nums text-sm font-bold {{ $hasDebt ? 'text-rose-400' : 'text-emerald-400' }}">
                            {{ $hasDebt ? __('Sisa') : __('Lunas') }} <x-money :amount="$hasDebt ? $catering->remaining_balance : 0" />
                        </div>
                        <div class="font-mono text-zinc-400 text-[11px]">
                            {{ __('Total') }} <x-money :amount="$catering->order->final_amount" />
                        </div>
                    </div>
                    <flux:badge size="sm" :color="$recBadgeColor">
                        {{ $recStatus->label() }}
                    </flux:badge>
                </div>

                <div class="grid grid-cols-2 gap-2 border-t border-white/10 pt-2.5">
                    @if ($catering->production_status === \App\Enums\ProductionStatus::PENDING)
                        <button
                            type="button"
                            wire:click="advanceStatus({{ $catering->id }})"
                            wire:confirm="{{ __('Mulai proses masak di dapur? Bahan baku resep akan dipotong otomatis dari stok.') }}"
                            class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-white/15 bg-white/10 px-3 py-2 text-xs font-semibold text-zinc-200 transition hover:bg-white/20"
                        >
                            <flux:icon name="fire" variant="micro" />
                            <span>{{ __('Mulai Masak') }}</span>
                        </button>
                    @elseif ($catering->production_status === \App\Enums\ProductionStatus::PREPARING)
                        <button
                            type="button"
                            wire:click="advanceStatus({{ $catering->id }})"
                            wire:confirm="{{ __('Konfirmasi pesanan telah diantar ke pemesan?') }}"
                            class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-amber-500/40 bg-amber-500/20 px-3 py-2 text-xs font-semibold text-amber-300 transition hover:bg-amber-500 hover:text-white"
                        >
                            <flux:icon name="truck" variant="micro" />
                            <span>{{ __('Kirim Pesanan') }}</span>
                        </button>
                    @else
                        <a
                            href="{{ route('documents.catering-invoice', $catering->id) }}"
                            target="_blank"
                            class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-500/35 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25"
                        >
                            <flux:icon name="document-text" variant="micro" />
                            <span>{{ __('Invoice PDF') }}</span>
                        </a>
                    @endif

                    @can('manage-receivables')
                        @if ($hasDebt)
                            <button
                                type="button"
                                wire:click="openPaymentModalFor({{ $catering->customer_id }}, {{ $catering->id }})"
                                class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-emerald-500/35 bg-emerald-500/15 px-3 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500/25"
                            >
                                <flux:icon name="banknotes" variant="micro" />
                                <span>{{ __('Bayar') }}</span>
                            </button>
                        @elseif ($catering->production_status !== \App\Enums\ProductionStatus::DELIVERED)
                            <a
                                href="{{ route('documents.catering-invoice', $catering->id) }}"
                                target="_blank"
                                class="inline-flex min-h-[40px] cursor-pointer items-center justify-center gap-1.5 rounded-xl border border-sky-500/35 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500/25"
                            >
                                <flux:icon name="document-text" variant="micro" />
                                <span>{{ __('Invoice PDF') }}</span>
                            </a>
                        @endif
                    @endcan
                </div>
            </div>
        @empty
            <div class="liquid-card p-6 text-center text-xs text-zinc-300">
                {{ __('Belum ada data pesanan katering.') }}
            </div>
        @endforelse
    </div>

    @if ($orders->hasPages())
        <div>
            {{ $orders->links() }}
        </div>
    @endif

    <!-- Modal Form Pemesanan Katering Baru -->
    <flux:modal name="catering-order-modal" class="w-[95vw] sm:w-full max-w-3xl max-h-[85vh] overflow-y-auto">
        <form wire:submit="saveOrder" class="space-y-6">
            <flux:heading size="lg">{{ __('Formulir Pemesanan Katering') }}</flux:heading>

            <!-- Bagian 1: Pelanggan & Jadwal -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                @php
                    $custOpts = ['' => __('-- Pilih Pelanggan --')];
                    foreach ($this->customers as $c) {
                        $custOpts[$c->id] = $c->name . ' (' . ($c->company_name ?: 'Perorangan') . ') - Sisa Plafon: Rp ' . number_format(max(0, (float) ($c->credit_limit - $c->current_balance)), 0, ',', '.');
                    }
                @endphp
                <x-glass-select
                    wire:model.live="customerId"
                    :options="$custOpts"
                    :label="__('Pelanggan Katering')"
                    placeholder="{{ __('-- Pilih Pelanggan --') }}"
                />

                <flux:input wire:model="totalPax" :label="__('Total Pax / Jumlah Porsi')" type="number" min="1" required />

                <flux:input wire:model="eventDate" :label="__('Tanggal Acara / Kirim')" type="date" required />
                <flux:input wire:model="deliveryTime" :label="__('Waktu Pengiriman')" type="time" required />
            </div>

            <flux:textarea wire:model="deliveryAddress" :label="__('Alamat Titik Antar Katering')" rows="2" required />

            <!-- Bagian 2: Pilihan Menu & Paket -->
            <div class="space-y-3 rounded-lg border p-4 border-white/10 bg-white/5">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-white">{{ __('Daftar Menu Paket') }}</span>
                    <button
                        type="button"
                        wire:click="addItem"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-300 transition-all duration-200 hover:bg-amber-500 hover:text-white"
                    >
                        <flux:icon name="plus" variant="micro" />
                        {{ __('Tambah Menu') }}
                    </button>
                </div>

                @foreach ($items as $idx => $item)
                    <div class="flex flex-col gap-2 rounded-md border p-3 sm:flex-row sm:items-center border-white/10 bg-zinc-900/40" wire:key="item-row-{{ $idx }}">
                        <div class="flex-1">
                            @php
                                $mOpts = ['' => __('-- Pilih Menu --')];
                                foreach ($this->availableMenus as $m) {
                                    $mOpts[$m->id] = $m->name . ' - Rp ' . number_format((float) $m->selling_price, 0, ',', '.');
                                }
                            @endphp
                            <x-glass-select
                                wire:model="items.{{ $idx }}.menu_id"
                                :options="$mOpts"
                                :label="$idx === 0 ? __('Pilih Menu') : ''"
                                placeholder="{{ __('-- Pilih Menu --') }}"
                            />
                        </div>

                        <div class="w-full sm:w-28">
                            <flux:input wire:model="items.{{ $idx }}.quantity" :label="$idx === 0 ? __('Porsi') : ''" type="number" min="1" required />
                        </div>

                        <div class="flex-1">
                            <flux:input wire:model="items.{{ $idx }}.notes" :label="$idx === 0 ? __('Catatan') : ''" placeholder="{{ __('Opsional (sambal pisah, dll)') }}" />
                        </div>

                        @if (count($items) > 1)
                            <div class="pt-2 sm:pt-6">
                                <button
                                    type="button"
                                    wire:click="removeItem({{ $idx }})"
                                    title="{{ __('Hapus baris') }}"
                                    aria-label="{{ __('Hapus baris menu paket') }}"
                                    class="btn-close-modal inline-flex size-9 cursor-pointer items-center justify-center rounded-xl border border-rose-500/40 bg-rose-500/15 text-rose-400 transition-all duration-200 hover:bg-rose-500 hover:text-white"
                                >
                                    <flux:icon name="trash" variant="micro" />
                                </button>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <!-- Bagian 3: Skema Pembayaran -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <x-glass-select
                    wire:model.live="paymentScheme"
                    :options="[
                        'TEMPO' => __('Kasbon Penuh / Tempo (Bayar Nanti)'),
                        'DP' => __('Uang Muka (DP)'),
                        'LUNAS' => __('Lunas di Muka (Full Payment)'),
                    ]"
                    :label="__('Skema Pembayaran')"
                    placeholder="{{ __('Pilih Skema...') }}"
                />

                <x-glass-select
                    wire:model="paymentMethod"
                    :options="[
                        'TRANSFER' => __('Transfer Bank'),
                        'CASH' => __('Tunai (Cash)'),
                        'QRIS' => __('QRIS'),
                    ]"
                    :label="__('Metode Pembayaran')"
                    placeholder="{{ __('Pilih Metode...') }}"
                />

                @if ($paymentScheme === 'DP')
                    <flux:input wire:model="dpAmount" :label="__('Nominal Uang Muka (DP)')" type="number" min="1" placeholder="Contoh: 500000" required />
                    <x-glass-select
                        wire:model="dpPaymentMethod"
                        :options="[
                            'TRANSFER' => __('Transfer Bank'),
                            'CASH' => __('Tunai (Cash)'),
                            'QRIS' => __('QRIS'),
                        ]"
                        :label="__('Metode Pembayaran DP')"
                        placeholder="{{ __('Pilih Metode DP...') }}"
                    />
                @endif

                <flux:input wire:model="dueDate" :label="__('Jatuh Tempo Pembayaran')" type="date" />
                <flux:input wire:model="discountAmount" :label="__('Potongan / Diskon (Rp)')" type="number" min="0" placeholder="0" />
            </div>

            <flux:textarea wire:model="notes" :label="__('Catatan Tambahan Pesanan')" rows="2" placeholder="{{ __('Permintaan khusus pemesan...') }}" />

            <div class="flex justify-end gap-2 pt-4 border-t border-white/10">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" data-test="catering-submit">
                    {{ __('Simpan & Jadwalkan Katering') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <!-- Modal Cicilan/Pelunasan (Di-mount terpisah untuk dapat dipanggil dari mana saja) -->
    <livewire:ledger.payment-installment-modal />
</section>
