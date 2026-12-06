<section class="mx-auto w-full max-w-7xl space-y-6 p-4 lg:p-8">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" level="1">{{ __('Buku Besar Piutang & Kasbon') }}</flux:heading>
            <flux:subheading>{{ __('Pencatatan mutasi piutang debitur, limit kasbon, dan riwayat pembayaran.') }}</flux:subheading>
        </div>

        <x-primary-button size="md" wire:click="openCustomerModal" class="sm:!w-auto sm:px-5" data-test="add-customer-btn">
            <flux:icon name="plus" variant="micro" />
            {{ __('Tambah Pelanggan') }}
        </x-primary-button>
    </div>

    <div class="grid grid-cols-1 items-start gap-5 lg:grid-cols-12">
        {{-- Kiri: daftar debitur --}}
        <div class="space-y-4 lg:col-span-4">
            <div class="relative flex w-full items-center">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4 text-zinc-400">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8" /><path d="m21 21-4.3-4.3" /></svg>
                </span>
                <input
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __('Cari kode, nama pelanggan...') }}"
                    aria-label="{{ __('Cari pelanggan') }}"
                    class="h-11 w-full rounded-2xl border border-white/15 bg-white/[0.04] pl-11 pr-4 text-sm leading-none text-white placeholder-zinc-400 focus:border-amber-500 focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none focus:ring-0"
                >
            </div>

            <div class="flex flex-wrap gap-1.5" role="tablist" aria-label="{{ __('Filter status pelunasan') }}" data-test="status-filter">
                @foreach (['all' => __('Semua'), 'unpaid' => __('Belum Lunas'), 'paid' => __('Lunas')] as $key => $label)
                    <button
                        type="button"
                        role="tab"
                        aria-selected="{{ $filter === $key ? 'true' : 'false' }}"
                        wire:click="setFilter('{{ $key }}')"
                        wire:key="filter-{{ $key }}"
                        data-test="filter-{{ $key }}"
                        class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none {{ $filter === $key ? 'border-amber-500/50 bg-amber-500/20 text-amber-300' : 'border-white/15 bg-white/[0.04] text-zinc-300 hover:bg-white/10 hover:text-white' }}"
                    >
                        {{ $label }}
                        <span class="font-mono tabular-nums text-zinc-300">{{ $this->statusCounts[$key] }}</span>
                    </button>
                @endforeach
            </div>

            <div class="overflow-hidden liquid-card divide-y divide-white/10 max-h-[700px] overflow-y-auto">
                @forelse ($this->customers as $customer)
                    @php
                        $isSelected = $selectedCustomerId === $customer->id;
                        $hasBalance = bccomp($customer->current_balance, '0.00', 2) > 0;
                        $isOverLimit = bccomp($customer->credit_limit, '0.00', 2) > 0 && bccomp($customer->current_balance, $customer->credit_limit, 2) > 0;
                    @endphp
                    <button
                        type="button"
                        wire:click="selectCustomer({{ $customer->id }})"
                        x-on:click="if (window.innerWidth < 1024) { $nextTick(() => document.getElementById('ledger-detail-panel')?.scrollIntoView({ behavior: 'smooth' })); }"
                        wire:key="cust-card-{{ $customer->id }}"
                        data-test="customer-card-{{ $customer->id }}"
                        class="w-full text-start p-3.5 transition-colors hover:bg-white/5 {{ $isSelected ? 'border-s-4 border-amber-500 bg-amber-950/25' : '' }}"
                    >
                        <div class="flex items-center justify-between gap-3">
                            {{-- Sisi kiri --}}
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold text-sm text-zinc-100 truncate">{{ $customer->name }}</div>
                                <div class="text-xs text-zinc-400 truncate mt-0.5">
                                    {{ $customer->company_name ?: __('Perorangan') }}
                                </div>
                            </div>

                            {{-- Sisi kanan --}}
                            <div class="shrink-0 flex flex-col items-end gap-1">
                                <div class="font-mono tabular-nums text-sm font-semibold {{ $hasBalance ? 'text-rose-400' : 'text-zinc-400' }}">
                                    <x-money :amount="$customer->current_balance" />
                                </div>
                                @if ($hasBalance)
                                    <span class="mr-0 rounded-md border border-rose-500/40 bg-rose-500/15 px-2 py-0.5 font-sans text-[10px] font-bold text-rose-300">{{ __('BELUM LUNAS') }}</span>
                                @else
                                    <span class="mr-0 rounded-md border border-emerald-500/40 bg-emerald-500/15 px-2 py-0.5 font-sans text-[10px] font-bold text-emerald-300">{{ __('LUNAS') }}</span>
                                @endif
                            </div>
                        </div>

                        @if ($isOverLimit)
                            <div class="mt-1.5 flex items-center gap-1.5 text-[11px] font-semibold text-rose-400">
                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10" />
                                    <line x1="12" y1="8" x2="12" y2="12" />
                                    <line x1="12" y1="16" x2="12.01" y2="16" />
                                </svg>
                                <span>{{ __('Plafon terlampaui') }}</span>
                            </div>
                        @endif
                    </button>
                @empty
                    <div class="p-8 text-center text-xs text-zinc-300">
                        {{ $search !== '' || $filter !== 'all' ? __('Tidak ada pelanggan yang cocok.') : __('Belum ada pelanggan. Klik Tambah Pelanggan untuk memulai.') }}
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Kanan: buku besar --}}
        <div id="ledger-detail-panel" class="min-w-0 space-y-6 lg:col-span-8">
            @if ($selectedCustomer)
                @php
                    $sisaPlafon = (new \BcMath\Number($selectedCustomer->credit_limit))->sub(new \BcMath\Number($selectedCustomer->current_balance))->value;
                    $isOverPlafon = (float) $selectedCustomer->credit_limit > 0 && bccomp($selectedCustomer->current_balance, $selectedCustomer->credit_limit, 2) > 0;
                    $hasDebt = bccomp($selectedCustomer->current_balance, '0.00', 2) > 0;
                @endphp

                <div class="liquid-card p-5 space-y-4">
                    <div class="space-y-3">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-amber-500">{{ $selectedCustomer->code }}</span>
                                    @if ($hasDebt)
                                        <span class="rounded-md border border-rose-500/40 bg-rose-500/15 px-2 py-0.5 text-[11px] font-bold text-rose-300" data-test="status-unpaid">{{ __('BELUM LUNAS') }}</span>
                                    @else
                                        <span class="rounded-md border border-emerald-500/40 bg-emerald-500/15 px-2 py-0.5 text-[11px] font-bold text-emerald-300" data-test="status-paid">{{ __('LUNAS (Tidak Ada Tagihan)') }}</span>
                                    @endif
                                    @unless ($selectedCustomer->is_active)
                                        <flux:badge size="sm" color="zinc">{{ __('Nonaktif') }}</flux:badge>
                                    @endunless
                                </div>
                                <h2 class="mt-1 text-lg font-bold text-white">{{ $selectedCustomer->name }}</h2>
                                <p class="text-xs text-zinc-300">
                                    {{ collect([$selectedCustomer->company_name, $selectedCustomer->phone_whatsapp])->filter()->implode(' • ') }}
                                </p>
                            </div>

                            <button
                                type="button"
                                wire:click="clearSelectedCustomer"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-white/15 bg-white/5 px-3 py-1.5 text-xs font-medium text-zinc-300 transition-colors hover:bg-white/10 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                data-test="close-selection-btn"
                            >
                                <svg class="size-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="18" y1="6" x2="6" y2="18"></line>
                                    <line x1="6" y1="6" x2="18" y2="18"></line>
                                </svg>
                                <span>{{ __('Tutup Pilihan') }}</span>
                            </button>
                        </div>

                        <div class="grid grid-cols-1 sm:flex sm:flex-wrap items-center gap-2">
                            @can('configure-credit-limit')
                                <button
                                    type="button"
                                    wire:click="openCreditLimitModal({{ $selectedCustomer->id }})"
                                    class="inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-xl border border-sky-500/45 bg-sky-500/15 px-3.5 py-2 text-xs font-semibold text-sky-300 shadow-[0_4px_14px_rgba(14,165,233,0.18)] transition-all duration-200 hover:bg-sky-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none sm:text-sm"
                                    data-test="edit-plafon-btn"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 4h-7m-4 0H3m14 8h-3m-4 0H3m18 8h-9m-4 0H3m11-16v4m-8 4v4m10 4v4" />
                                    </svg>
                                    {{ __('Ubah Plafon') }}
                                </button>
                            @endcan

                            @can('manage-receivables')
                                <button
                                    type="button"
                                    wire:click="openKasbonModal({{ $selectedCustomer->id }})"
                                    class="inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-xl border border-amber-500/45 bg-amber-500/15 px-3.5 py-2 text-xs font-semibold text-amber-300 shadow-[0_4px_14px_rgba(245,158,11,0.18)] transition-all duration-200 hover:bg-amber-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none sm:text-sm"
                                    data-test="add-kasbon-btn"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <line x1="12" y1="5" x2="12" y2="19" />
                                        <line x1="5" y1="12" x2="19" y2="12" />
                                    </svg>
                                    {{ __('Catat Kasbon') }}
                                </button>

                                <button
                                    type="button"
                                    @disabled(! $hasDebt)
                                    wire:click="openPaymentModal({{ $selectedCustomer->id }})"
                                    @if (! $hasDebt) title="{{ __('Tidak ada tagihan yang perlu dilunasi.') }}" @endif
                                    class="inline-flex min-h-[42px] cursor-pointer items-center justify-center gap-2 rounded-xl border border-emerald-500/45 bg-emerald-500/15 px-3.5 py-2 text-xs font-semibold text-emerald-300 shadow-[0_4px_14px_rgba(16,185,129,0.18)] transition-all duration-200 hover:bg-emerald-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none disabled:cursor-not-allowed disabled:border-white/15 disabled:bg-white/[0.03] disabled:text-zinc-500 disabled:shadow-none disabled:hover:bg-white/[0.03] disabled:hover:text-zinc-500 sm:text-sm"
                                    data-test="record-pay-btn"
                                >
                                    <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <rect width="20" height="12" x="2" y="6" rx="2" />
                                        <circle cx="12" cy="12" r="2" />
                                        <path d="M6 12h.01M18 12h.01" />
                                    </svg>
                                    {{ __('Terima Pembayaran / Lunasi') }}
                                </button>
                            @endcan
                        </div>
                    </div>

                    @unless ($hasDebt)
                        <p class="text-xs text-zinc-300">{{ __('Tidak ada tagihan. Tombol pembayaran aktif lagi setelah ada kasbon baru.') }}</p>
                    @endunless

                    <div class="mt-4 grid grid-cols-1 gap-3 border-t border-white/10 pt-4 sm:grid-cols-3">
                        <div class="rounded-lg bg-white/5 p-3">
                            <span class="text-xs text-zinc-300">{{ __('Saldo Piutang Berjalan') }}</span>
                            <div class="font-mono text-base font-bold {{ $hasDebt ? 'text-rose-400' : 'text-emerald-400' }}">
                                <x-money :amount="$selectedCustomer->current_balance" />
                            </div>
                        </div>

                        <div class="rounded-lg bg-white/5 p-3">
                            <span class="text-xs text-zinc-300">{{ __('Plafon Limit Kredit') }}</span>
                            <div class="font-mono text-base font-bold text-zinc-200">
                                <x-money :amount="$selectedCustomer->credit_limit" />
                            </div>
                        </div>

                        <div class="rounded-lg bg-white/5 p-3">
                            <span class="text-xs text-zinc-300">{{ __('Sisa Plafon Tersedia') }}</span>
                            <div class="font-mono text-base font-bold {{ $isOverPlafon ? 'text-rose-400' : 'text-emerald-400' }}">
                                <x-money :amount="max(0, (float) $sisaPlafon)" />
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-full rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl overflow-hidden">
                    <div class="flex items-center justify-between border-b border-white/10 px-4 py-3">
                        <span class="text-sm font-semibold text-zinc-200">{{ __('Riwayat Mutasi Buku Besar') }}</span>
                        <span class="text-xs text-zinc-400">{{ __('(Append-only, tidak dapat diubah)') }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <flux:table class="w-full min-w-[640px] lg:min-w-0 lg:w-full lg:table-fixed">
                        <flux:table.columns>
                            <flux:table.column align="center" class="w-[22%] !px-2.5 !py-3 !text-xs text-center">{{ __('Waktu & Referensi') }}</flux:table.column>
                            <flux:table.column align="center" class="w-[30%] !px-2.5 !py-3 !text-xs text-center">{{ __('Keterangan') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[15%] !px-2.5 !py-3 !text-xs text-right">{{ __('Tagihan (+)') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[15%] !px-2.5 !py-3 !text-xs text-right">{{ __('Bayar (−)') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[18%] !px-2.5 !py-3 !text-xs text-right">{{ __('Saldo') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @forelse ($ledgerEntries as $entry)
                                @php
                                    $isDebit = $entry->transaction_type === \App\Enums\LedgerType::DEBIT;
                                @endphp
                                <flux:table.row :key="$entry->id" wire:key="entry-{{ $entry->id }}">
                                    <!-- Waktu & Referensi -->
                                    <flux:table.cell align="center" class="!px-2.5 !py-3 text-center overflow-hidden">
                                        <div class="flex flex-col items-center justify-center gap-1 text-center w-full min-w-0">
                                            <span class="font-mono text-xs font-bold text-zinc-200 block w-full max-w-full truncate">{{ $entry->reference_number }}</span>
                                            <span class="font-mono tabular-nums text-xs text-zinc-400">
                                                {{ $entry->created_at->format('d/m/Y H:i') }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="openDetail({{ $entry->id }})"
                                                aria-label="{{ __('Lihat detail mutasi :ref', ['ref' => $entry->reference_number]) }}"
                                                class="inline-flex cursor-pointer items-center rounded-md border border-amber-500/40 bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-300 transition hover:bg-amber-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                                data-test="ledger-detail-{{ $entry->id }}"
                                            >
                                                {{ __('Lihat Detail') }}
                                            </button>
                                        </div>
                                    </flux:table.cell>

                                    <!-- Keterangan -->
                                    <flux:table.cell align="center" class="!px-2.5 !py-3 text-center overflow-hidden whitespace-normal">
                                        <div class="flex flex-col items-center justify-center text-center">
                                            <span class="block text-xs text-zinc-200 line-clamp-2 leading-relaxed break-words text-center" title="{{ $entry->notes }}">{{ $entry->notes ?: '-' }}</span>
                                        </div>
                                    </flux:table.cell>

                                    <!-- Tagihan (+) -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        @if ($isDebit)
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-semibold text-amber-400">+<x-money :amount="$entry->amount" /></span>
                                        @else
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap text-zinc-600">—</span>
                                        @endif
                                    </flux:table.cell>

                                    <!-- Bayar (−) -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        @if (! $isDebit)
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-semibold text-emerald-400">−<x-money :amount="$entry->amount" /></span>
                                        @else
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap text-zinc-600">—</span>
                                        @endif
                                    </flux:table.cell>

                                    <!-- Saldo -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-bold text-white">
                                            <x-money :amount="$entry->balance_after" />
                                        </span>
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-8 text-center text-xs text-zinc-400">
                                        {{ __('Belum ada mutasi. Klik Catat Kasbon untuk mencatat utang pertama.') }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                    </div>
                </div>
            @else
                {{-- Card Ringkasan Piutang Keseluruhan --}}
                <div class="liquid-card p-5 space-y-4" data-test="overall-summary-card">
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-md border border-amber-500/40 bg-amber-500/15 px-2 py-0.5 font-sans text-[11px] font-bold text-amber-300">{{ __('RINGKASAN') }}</span>
                        </div>
                        <h2 class="mt-1 text-lg font-bold text-white">{{ __('Ringkasan Piutang Keseluruhan') }}</h2>
                        <p class="text-xs text-zinc-300 leading-relaxed">
                            {{ __('Klik salah satu pelanggan di daftar kiri untuk melihat rincian akun, mengubah plafon, atau mencatat pembayaran.') }}
                        </p>
                    </div>

                    <div class="mt-4 grid grid-cols-1 gap-3.5 border-t border-white/10 pt-4 sm:grid-cols-3">
                        <div class="rounded-lg bg-white/5 p-3 flex flex-col justify-between">
                            <div>
                                <span class="text-xs text-zinc-300">{{ __('Total Piutang Berjalan') }}</span>
                                <div class="mt-0.5 font-mono text-base font-bold text-rose-400">
                                    <x-money :amount="$this->overallSummary['total_receivables']" />
                                </div>
                            </div>
                            <span class="mt-1.5 text-xs text-zinc-400">
                                {{ __(':count debitur belum lunas', ['count' => $this->overallSummary['unpaid_customers_count']]) }}
                            </span>
                        </div>

                        <div class="rounded-lg bg-white/5 p-3 flex flex-col justify-between">
                            <div>
                                <span class="text-xs text-zinc-300">{{ __('Total Plafon Kredit') }}</span>
                                <div class="mt-0.5 font-mono text-base font-bold text-zinc-200">
                                    <x-money :amount="$this->overallSummary['total_credit_limit']" />
                                </div>
                            </div>
                            <span class="mt-1.5 text-xs text-zinc-400">
                                {{ __(':count total pelanggan', ['count' => $this->overallSummary['total_customers_count']]) }}
                            </span>
                        </div>

                        <div class="rounded-lg bg-white/5 p-3 flex flex-col justify-between">
                            <div>
                                <span class="text-xs text-zinc-300">{{ __('Sisa Plafon Keseluruhan') }}</span>
                                <div class="mt-0.5 font-mono text-base font-bold {{ $this->overallSummary['is_over_limit'] ? 'text-rose-400' : 'text-emerald-400' }}">
                                    <x-money :amount="$this->overallSummary['remaining_credit_limit']" />
                                </div>
                            </div>
                            <span class="mt-1.5 text-xs text-zinc-400">
                                {{ __('Kapasitas kredit tersedia') }}
                            </span>
                        </div>
                    </div>
                </div>

                {{-- Tabel Mutasi Kasbon Terbaru (Semua Pelanggan) --}}
                <div class="w-full rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl overflow-hidden" data-test="all-mutations-card">
                    <div class="flex items-center justify-between border-b border-white/10 px-4 py-3">
                        <span class="text-sm font-semibold text-zinc-200">{{ __('Mutasi Kasbon Terbaru (Semua Pelanggan)') }}</span>
                        <span class="text-xs text-zinc-400">{{ __('(Append-only, lintas pelanggan)') }}</span>
                    </div>

                    <div class="overflow-x-auto">
                        <flux:table class="w-full min-w-[640px] lg:min-w-0 lg:w-full lg:table-fixed">
                        <flux:table.columns>
                            <flux:table.column align="center" class="w-[22%] !px-2.5 !py-3 !text-xs text-center">{{ __('Waktu & Referensi') }}</flux:table.column>
                            <flux:table.column align="center" class="w-[30%] !px-2.5 !py-3 !text-xs text-center">{{ __('Keterangan') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[15%] !px-2.5 !py-3 !text-xs text-right">{{ __('Tagihan (+)') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[15%] !px-2.5 !py-3 !text-xs text-right">{{ __('Bayar (−)') }}</flux:table.column>
                            <flux:table.column align="end" class="w-[18%] !px-2.5 !py-3 !text-xs text-right">{{ __('Saldo') }}</flux:table.column>
                        </flux:table.columns>

                        <flux:table.rows>
                            @forelse ($this->recentLedgerEntries as $entry)
                                @php
                                    $isDebit = $entry->transaction_type === \App\Enums\LedgerType::DEBIT;
                                @endphp
                                <flux:table.row :key="$entry->id" wire:key="all-entry-{{ $entry->id }}">
                                    <!-- Waktu & Referensi -->
                                    <flux:table.cell align="center" class="!px-2.5 !py-3 text-center overflow-hidden">
                                        <div class="flex flex-col items-center justify-center gap-1 text-center w-full min-w-0">
                                            <span class="font-mono text-xs font-bold text-zinc-200 block w-full max-w-full truncate">{{ $entry->reference_number }}</span>
                                            <span class="font-mono tabular-nums text-xs text-zinc-400">
                                                {{ $entry->created_at->format('d/m/Y H:i') }}
                                            </span>
                                            <button
                                                type="button"
                                                wire:click="openDetail({{ $entry->id }})"
                                                aria-label="{{ __('Lihat detail mutasi :ref', ['ref' => $entry->reference_number]) }}"
                                                class="inline-flex cursor-pointer items-center rounded-md border border-amber-500/40 bg-amber-500/15 px-2 py-0.5 text-[10px] font-semibold text-amber-300 transition hover:bg-amber-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                                data-test="all-ledger-detail-{{ $entry->id }}"
                                            >
                                                {{ __('Lihat Detail') }}
                                            </button>
                                        </div>
                                    </flux:table.cell>

                                    <!-- Keterangan -->
                                    <flux:table.cell align="center" class="!px-2.5 !py-3 text-center overflow-hidden whitespace-normal">
                                        <div class="flex flex-col items-center justify-center text-center gap-0.5">
                                            <button
                                                type="button"
                                                wire:click="selectCustomer({{ $entry->customer_id }})"
                                                class="text-center font-medium text-xs text-zinc-100 hover:text-amber-400 hover:underline transition-colors truncate focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none rounded max-w-full"
                                                title="{{ $entry->customer?->name }}"
                                                data-test="select-customer-from-mutation-{{ $entry->id }}"
                                            >
                                                {{ $entry->customer?->name ?? __('Pelanggan') }}
                                            </button>
                                            <span class="block text-xs text-zinc-400 line-clamp-2 leading-relaxed break-words text-center" title="{{ $entry->notes }}">
                                                {{ $entry->notes ?: '-' }}
                                            </span>
                                        </div>
                                    </flux:table.cell>

                                    <!-- Tagihan (+) -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        @if ($isDebit)
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-semibold text-amber-400">+<x-money :amount="$entry->amount" /></span>
                                        @else
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap text-zinc-600">—</span>
                                        @endif
                                    </flux:table.cell>

                                    <!-- Bayar (−) -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        @if (! $isDebit)
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-semibold text-emerald-400">−<x-money :amount="$entry->amount" /></span>
                                        @else
                                            <span class="text-[13px] font-mono tabular-nums whitespace-nowrap text-zinc-600">—</span>
                                        @endif
                                    </flux:table.cell>

                                    <!-- Saldo -->
                                    <flux:table.cell align="end" class="!px-2.5 !py-3 text-right">
                                        <span class="text-[13px] font-mono tabular-nums whitespace-nowrap font-bold text-white">
                                            <x-money :amount="$entry->balance_after" />
                                        </span>
                                    </flux:table.cell>
                                </flux:table.row>
                            @empty
                                <flux:table.row>
                                    <flux:table.cell colspan="5" class="py-8 text-center text-xs text-zinc-400">
                                        {{ __('Belum ada riwayat mutasi piutang.') }}
                                    </flux:table.cell>
                                </flux:table.row>
                            @endforelse
                        </flux:table.rows>
                    </flux:table>
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Modal tambah pelanggan --}}
    <flux:modal name="customer-modal" class="w-[95vw] sm:w-full max-w-lg max-h-[85vh] overflow-y-auto !border !border-white/15 !bg-[#111114] !rounded-3xl">
        <form wire:submit="saveCustomer" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Tambah Pelanggan') }}</flux:heading>
                <flux:subheading>{{ __('Daftarkan orang atau instansi yang akan berutang.') }}</flux:subheading>
            </div>

            <flux:input wire:model="customerName" :label="__('Nama Pelanggan')" required autocomplete="off" data-test="customer-name-input" />
            <flux:input wire:model="customerCompany" :label="__('Perusahaan / Instansi (opsional)')" autocomplete="off" />
            <flux:input wire:model="customerPhone" :label="__('Nomor HP / WhatsApp')" type="tel" required autocomplete="off" data-test="customer-phone-input" />
            <flux:textarea wire:model="customerAddress" :label="__('Alamat (opsional)')" rows="2" />
            @can('configure-credit-limit')
                <flux:input wire:model="customerCreditLimit" :label="__('Plafon Kredit (Rp)')" type="number" min="0" required data-test="customer-limit-input" />
            @else
                <p class="text-xs text-zinc-300">{{ __('Plafon awal Rp 500.000. Hanya pemilik yang bisa mengubahnya.') }}</p>
            @endcan

            <div class="flex justify-end gap-2 border-t border-white/10 pt-3">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <x-primary-button size="sm" type="submit" data-test="customer-save">{{ __('Simpan Pelanggan') }}</x-primary-button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal catat kasbon --}}
    <flux:modal name="kasbon-modal" class="w-[95vw] sm:w-full max-w-md max-h-[85vh] overflow-y-auto !border !border-white/15 !bg-[#111114] !rounded-3xl">
        <form wire:submit="saveKasbon" class="space-y-4">
            <div>
                <flux:heading size="lg">{{ __('Catat Kasbon') }}</flux:heading>
                <flux:subheading>
                    @if ($selectedCustomer)
                        {{ __('Utang baru untuk :name. Sisa plafon', ['name' => $selectedCustomer->name]) }}
                        <x-money :amount="max(0, (float) ($sisaPlafon ?? 0))" class="font-bold text-emerald-400" />
                    @endif
                </flux:subheading>
            </div>

            <flux:input wire:model="kasbonAmount" :label="__('Nominal Kasbon (Rp)')" type="number" min="1" required autocomplete="off" data-test="kasbon-amount-input" />
            <flux:input wire:model="kasbonNotes" :label="__('Keperluan')" placeholder="{{ __('Contoh: makan siang 5 porsi') }}" required autocomplete="off" data-test="kasbon-notes-input" />
            <flux:input wire:model="kasbonDate" :label="__('Tanggal')" type="date" required data-test="kasbon-date-input" />
            @error('credit_limit')
                <p class="text-xs text-rose-400">{{ $message }}</p>
            @enderror

            <div class="flex justify-end gap-2 border-t border-white/10 pt-3">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <x-primary-button size="sm" type="submit" data-test="kasbon-save">{{ __('Simpan Kasbon') }}</x-primary-button>
            </div>
        </form>
    </flux:modal>

    {{-- Modal detail mutasi --}}
    <flux:modal name="ledger-detail-modal" class="w-[95vw] sm:w-full max-w-xl max-h-[85vh] overflow-y-auto !border !border-white/15 !bg-[#111114] !rounded-3xl" :closable="false">
        @if ($detailEntry)
            @php
                $detailIsDebit = $detailEntry->transaction_type === \App\Enums\LedgerType::DEBIT;
                $detailPayment = $detailEntry->payments->first();
                $detailOrder = $detailEntry->cateringOrder?->order;
                $detailBefore = $detailIsDebit
                    ? (new \BcMath\Number($detailEntry->balance_after))->sub(new \BcMath\Number($detailEntry->amount))->value
                    : (new \BcMath\Number($detailEntry->balance_after))->add(new \BcMath\Number($detailEntry->amount))->value;
            @endphp
            <div class="space-y-4" data-test="ledger-detail">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <flux:heading size="lg">{{ __('Detail Mutasi') }}</flux:heading>
                        <p class="font-mono text-xs font-bold text-zinc-300">{{ $detailEntry->reference_number }}</p>
                    </div>
                    <flux:modal.close>
                        <button type="button" aria-label="{{ __('Tutup detail mutasi') }}" class="btn-close-modal inline-flex size-8 cursor-pointer items-center justify-center rounded-xl border border-rose-500/50 bg-rose-500/15 text-rose-300">
                            <span aria-hidden="true">×</span>
                        </button>
                    </flux:modal.close>
                </div>

                <dl class="grid grid-cols-2 gap-3 text-xs">
                    <div class="rounded-lg bg-white/5 p-3">
                        <dt class="text-zinc-300">{{ __('Status') }}</dt>
                        <dd class="mt-0.5 font-semibold {{ $detailIsDebit ? 'text-amber-400' : 'text-emerald-400' }}">
                            {{ $detailIsDebit ? __('Tagihan Masuk (+)') : __('Pembayaran Diterima (−)') }}
                        </dd>
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <dt class="text-zinc-300">{{ __('Dicatat') }}</dt>
                        <dd class="mt-0.5 font-mono tabular-nums text-zinc-100">{{ $detailEntry->created_at->format('d/m/Y H:i') }}</dd>
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <dt class="text-zinc-300">{{ __('Petugas') }}</dt>
                        <dd class="mt-0.5 text-zinc-100">{{ $detailEntry->recordedBy?->name ?: '-' }}</dd>
                    </div>
                    <div class="rounded-lg bg-white/5 p-3">
                        <dt class="text-zinc-300">{{ __('Sumber') }}</dt>
                        <dd class="mt-0.5 text-zinc-100">
                            @if ($detailOrder)
                                {{ __('Pesanan katering :no', ['no' => $detailOrder->invoice_number]) }}
                            @elseif ($detailPayment)
                                {{ __('Pembayaran :metode', ['metode' => $detailPayment->payment_method->label()]) }}
                            @else
                                {{ __('Kasbon manual') }}
                            @endif
                        </dd>
                    </div>
                </dl>

                @if ($detailEntry->notes)
                    <p class="rounded-lg bg-white/5 p-3 text-xs text-zinc-200">{{ $detailEntry->notes }}</p>
                @endif

                @if ($detailOrder && $detailOrder->items->isNotEmpty())
                    <div class="overflow-hidden rounded-xl border border-white/10">
                        <table class="w-full text-xs" data-test="ledger-detail-items">
                            <thead class="bg-white/5 text-zinc-300">
                                <tr>
                                    <th scope="col" class="px-3 py-2 text-left font-semibold">{{ __('Menu') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold">{{ __('Porsi') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold">{{ __('Harga') }}</th>
                                    <th scope="col" class="px-3 py-2 text-right font-semibold">{{ __('Subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-white/10">
                                @foreach ($detailOrder->items as $item)
                                    <tr wire:key="detail-item-{{ $item->id }}">
                                        <td class="px-3 py-2 text-zinc-100">{{ $item->menu?->name ?? '-' }}</td>
                                        <td class="px-3 py-2 text-right font-mono tabular-nums text-zinc-200">{{ rtrim(rtrim((string) $item->quantity, '0'), '.') }}</td>
                                        <td class="px-3 py-2 text-right text-zinc-200"><x-money :amount="$item->unit_price" /></td>
                                        <td class="px-3 py-2 text-right text-zinc-100"><x-money :amount="$item->subtotal_price" /></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="space-y-1 rounded-xl border border-white/10 bg-white/5 p-3 text-xs">
                    <div class="flex justify-between text-zinc-300">
                        <span>{{ __('Saldo Sebelumnya') }}</span>
                        <x-money :amount="$detailBefore" />
                    </div>
                    <div class="flex justify-between font-semibold {{ $detailIsDebit ? 'text-amber-400' : 'text-emerald-400' }}">
                        <span>{{ __('Nominal Mutasi') }}</span>
                        <span class="font-mono tabular-nums">{{ $detailIsDebit ? '+' : '−' }}<x-money :amount="$detailEntry->amount" /></span>
                    </div>
                    <div class="flex justify-between border-t border-white/10 pt-1 font-bold text-white">
                        <span>{{ __('Saldo Sisa Akhir') }}</span>
                        <x-money :amount="$detailEntry->balance_after" />
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-white/10 pt-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @if ($detailEntry->catering_order_id)
                            <a
                                href="{{ route('documents.catering-invoice', $detailEntry->catering_order_id) }}"
                                target="_blank"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-sky-500/40 bg-sky-500/15 px-3 py-2 text-xs font-semibold text-sky-300 transition hover:bg-sky-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                data-test="ledger-invoice-{{ $detailEntry->id }}"
                            >
                                <flux:icon name="document-text" variant="micro" />
                                <span>{{ __('Unduh Invoice PDF') }}</span>
                            </a>
                        @endif
                        @if ($detailPayment)
                            <a
                                href="{{ route('documents.payment-receipt', $detailPayment->id) }}"
                                target="_blank"
                                class="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-emerald-500/40 bg-emerald-500/15 px-3 py-2 text-xs font-semibold text-emerald-300 transition hover:bg-emerald-500 hover:text-white focus-visible:ring-2 focus-visible:ring-amber-400/60 focus:outline-none"
                                data-test="ledger-receipt-{{ $detailEntry->id }}"
                            >
                                <flux:icon name="receipt-percent" variant="micro" />
                                <span>{{ __('Unduh Kuitansi PDF') }}</span>
                            </a>
                        @endif
                    </div>

                    <flux:modal.close>
                        <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Tutup') }}</button>
                    </flux:modal.close>
                </div>
            </div>
        @endif
    </flux:modal>

    {{-- Modal ubah plafon (owner) --}}
    <flux:modal name="credit-limit-modal" class="w-[95vw] sm:w-full max-w-md max-h-[85vh] overflow-y-auto">
        <form wire:submit="saveCreditLimit" class="space-y-4">
            <flux:heading size="lg">{{ __('Ubah Plafon Limit Kredit') }}</flux:heading>
            <flux:subheading>{{ __('Tentukan batas pagu maksimal piutang kasbon untuk debitur ini.') }}</flux:subheading>

            <flux:input wire:model="newCreditLimit" :label="__('Nominal Limit Kredit (Rp)')" type="number" min="0" required data-test="credit-limit-input" />

            <div class="flex justify-end gap-2 border-t border-white/10 pt-3">
                <flux:modal.close>
                    <button type="button" class="btn-batal inline-flex cursor-pointer items-center justify-center rounded-xl px-4 py-2.5 text-sm font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/50 hover:bg-rose-600 hover:text-white shadow-[0_4px_14px_rgba(244,63,94,0.2)] transition-all duration-200">{{ __('Batal') }}</button>
                </flux:modal.close>
                <flux:button variant="primary" type="submit" data-test="credit-limit-save">
                    {{ __('Simpan Plafon') }}
                </flux:button>
            </div>
        </form>
    </flux:modal>

    <livewire:ledger.payment-installment-modal />
</section>
