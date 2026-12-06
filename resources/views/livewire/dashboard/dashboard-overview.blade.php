<div class="flex h-full w-full min-w-0 flex-1 flex-col gap-4 2xl:gap-6" data-test="dashboard-overview">
    {{-- Header Sambutan & Filter Periode --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <flux:heading size="xl" class="text-xl font-bold tracking-tight text-white xl:text-2xl 2xl:text-[28px]">
                {{ __('Selamat datang, :name', ['name' => auth()->user()->name]) }}
            </flux:heading>
            <flux:text class="text-zinc-400 font-medium">{{ auth()->user()->role->label() }}</flux:text>
        </div>

        {{-- Filter Rentang Waktu (Khusus Owner / Gate view-financials) --}}
        @can('view-financials')
            <div class="flex flex-col items-start gap-2 sm:flex-row sm:items-center sm:gap-3" data-test="period-filter">
                <div class="liquid-glass-pill inline-flex max-w-full overflow-x-auto no-scrollbar rounded-full p-1">
                    <button
                        type="button"
                        wire:click="setPeriod('today')"
                        data-test="period-today"
                        class="cursor-pointer rounded-full px-3 sm:px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition {{ $period === 'today' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                    >
                        {{ __('Hari Ini') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setPeriod('week')"
                        data-test="period-week"
                        class="cursor-pointer rounded-full px-3 sm:px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition {{ $period === 'week' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                    >
                        {{ __('Minggu Ini') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setPeriod('month')"
                        data-test="period-month"
                        class="cursor-pointer rounded-full px-3 sm:px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition {{ $period === 'month' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                    >
                        {{ __('Bulan Ini') }}
                    </button>
                    <button
                        type="button"
                        wire:click="setPeriod('custom')"
                        data-test="period-custom"
                        class="cursor-pointer rounded-full px-3 sm:px-3.5 py-1.5 text-xs font-medium whitespace-nowrap transition {{ $period === 'custom' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                    >
                        {{ __('Custom') }}
                    </button>
                </div>

            </div>
        @endcan
    </div>

    {{-- Error validasi custom date --}}
    @error('customStartDate')
        <div class="liquid-glass rounded-2xl border-rose-500/30 bg-rose-950/40 p-3 text-xs text-rose-300" data-test="error-start-date">
            {{ $message }}
        </div>
    @enderror
    @error('customEndDate')
        <div class="liquid-glass rounded-2xl border-rose-500/30 bg-rose-950/40 p-3 text-xs text-rose-300" data-test="error-end-date">
            {{ $message }}
        </div>
    @enderror

    {{-- Kalender rentang laporan (mode Custom) --}}
    @can('view-financials')
        @if ($period === 'custom')
            <div
                class="w-full rounded-3xl border border-white/15 p-5 liquid-glass"
                data-test="custom-calendar-card"
                x-data="periodCalendar(@js($customStartDate), @js($customEndDate))"
            >
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-white">{{ __('Kalender Rentang Laporan') }}</h2>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="rounded-full border border-amber-500/30 bg-amber-500/15 px-3 py-1 font-mono text-xs font-semibold text-amber-300" x-text="label"></span>
                            <button type="button" @click="quick(7)" class="cursor-pointer rounded-lg border border-white/10 bg-white/[0.05] px-2.5 py-1 text-[11px] font-semibold text-zinc-300 transition hover:bg-white/10 hover:text-white">{{ __('7 Hari') }}</button>
                            <button type="button" @click="quick(14)" class="cursor-pointer rounded-lg border border-white/10 bg-white/[0.05] px-2.5 py-1 text-[11px] font-semibold text-zinc-300 transition hover:bg-white/10 hover:text-white">{{ __('14 Hari') }}</button>
                            <button type="button" @click="quickMonth()" class="cursor-pointer rounded-lg border border-white/10 bg-white/[0.05] px-2.5 py-1 text-[11px] font-semibold text-zinc-300 transition hover:bg-white/10 hover:text-white">{{ __('Bulan Ini') }}</button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" @click="shiftMonth(-1)" aria-label="{{ __('Bulan sebelumnya') }}" class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-white/[0.05] text-white transition hover:bg-amber-500/20">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
                        </button>
                        <span class="min-w-[9rem] text-center text-sm font-semibold text-white capitalize" x-text="monthLabel" data-test="calendar-month"></span>
                        <button type="button" @click="shiftMonth(1)" aria-label="{{ __('Bulan berikutnya') }}" class="flex size-9 cursor-pointer items-center justify-center rounded-xl border border-white/15 bg-white/[0.05] text-white transition hover:bg-amber-500/20">
                            <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
                        </button>
                        <x-primary-button size="sm"
                            @click="apply()"
                            x-bind:disabled="! start"
                            data-test="custom-range-apply"
                        >
                            {{ __('Terapkan Rentang') }}
                        </x-primary-button>
                    </div>
                </div>

                <div class="mt-4 overflow-hidden rounded-2xl border border-white/10">
                    <div class="grid grid-cols-7 bg-gradient-to-r from-amber-500 to-orange-600 py-2.5 text-center text-xs font-bold tracking-wider text-white uppercase">
                        @foreach (['MIN', 'SEN', 'SEL', 'RAB', 'KAM', 'JUM', 'SAB'] as $weekday)
                            <span>{{ $weekday }}</span>
                        @endforeach
                    </div>

                    <div class="grid grid-cols-7">
                        <template x-for="cell in cells" :key="cell.key">
                            <button
                                type="button"
                                @click="pick(cell.date)"
                                @mouseenter="hover = cell.date"
                                x-bind:disabled="! cell.inMonth"
                                x-bind:class="cellClass(cell)"
                                class="relative flex min-h-[64px] cursor-pointer flex-col justify-between border-r border-b border-white/10 p-2 text-left transition last:border-r-0 sm:min-h-[72px]"
                            >
                                <span class="font-mono text-xs" x-text="cell.day"></span>
                                <span x-show="isEndpoint(cell.date)" class="h-1 w-full rounded-full bg-amber-400"></span>
                            </button>
                        </template>
                    </div>
                </div>
            </div>
        @endif
    @endcan

    {{-- Peringatan Margin Kritis (Owner & Kitchen) --}}
    @canany(['manage-recipes', 'view-financials'])
        <livewire:dashboard.margin-alert-badge />
    @endcanany

    {{-- Ekspor Excel (Owner) --}}
    @can('export-reports')
        <div class="liquid-glass flex flex-col gap-3 rounded-2xl px-4 py-2.5 sm:flex-row sm:items-center sm:justify-between 2xl:px-5 2xl:py-3.5" data-test="export-panel">
            <div>
                <flux:heading size="sm" class="text-white">{{ __('Ekspor Laporan (.xlsx)') }}</flux:heading>
                <flux:text class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Isi laporan mengikuti periode di atas.') }}</flux:text>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 lg:flex lg:flex-wrap gap-2 w-full lg:w-auto">
                <a
                    href="{{ route('exports.sales-mutation', ['start_date' => $this->resolvedPeriod['start']->toDateString(), 'end_date' => $this->resolvedPeriod['end']->toDateString()]) }}"
                    data-test="export-sales"
                    class="liquid-glass-pill inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium text-amber-300 transition hover:bg-amber-500/20"
                >
                    <flux:icon name="arrow-down-tray" class="size-3.5" />
                    {{ __('Mutasi Penjualan') }}
                </a>
                <a
                    href="{{ route('exports.raw-materials') }}"
                    data-test="export-raw-materials"
                    class="liquid-glass-pill inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium text-zinc-200 transition hover:bg-white/10"
                >
                    <flux:icon name="arrow-down-tray" class="size-3.5" />
                    {{ __('Inventaris Bahan') }}
                </a>
                <a
                    href="{{ route('exports.receivables') }}"
                    data-test="export-receivables"
                    class="liquid-glass-pill inline-flex min-h-[40px] items-center justify-center gap-1.5 rounded-full px-3.5 py-1.5 text-xs font-medium text-zinc-200 transition hover:bg-white/10"
                >
                    <flux:icon name="arrow-down-tray" class="size-3.5" />
                    {{ __('Buku Piutang') }}
                </a>
            </div>
        </div>
    @endcan

    {{-- Owner: ringkasan keuangan dan diagram --}}
    @can('view-financials')
        @if ($this->summary !== null)
            {{-- ROW 1: 4 KARTU KPI UTAMA --}}
            <div
                class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 sm:gap-4 2xl:gap-5"
                data-test="financial-kpi-cards"
            >
                {{-- KPI 1: Omzet Penjualan + Tren + Sparkline --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-3.5 2xl:p-5" data-test="kpi-revenue">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                                {{ __('Omzet Penjualan') }}
                            </span>
                            @if ($this->kpiTrend && $this->kpiTrend['revenue_change_percent'] !== null)
                                @php
                                    $isPositive = ! str_starts_with($this->kpiTrend['revenue_change_percent'], '-');
                                @endphp
                                <span class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-xs font-mono font-semibold tabular-nums {{ $isPositive ? 'text-emerald-400' : 'text-rose-400' }}">
                                    <flux:icon name="{{ $isPositive ? 'arrow-trending-up' : 'arrow-trending-down' }}" class="size-3" />
                                    {{ $isPositive ? '+' : '' }}{{ $this->kpiTrend['revenue_change_percent'] }}%
                                </span>
                            @else
                                <span class="rounded-full p-2 text-amber-400 bg-amber-500/10">
                                    <flux:icon name="banknotes" class="size-4" />
                                </span>
                            @endif
                        </div>

                        <div class="mt-4 flex items-baseline">
                            <span class="font-mono text-xl font-bold tracking-tight tabular-nums text-white xl:text-2xl 2xl:text-[26px]" data-test="revenue-value">
                                <x-money :amount="$this->summary['revenue']" />
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-400" data-test="revenue-sub-info">
                            <span class="font-mono font-medium text-zinc-300 tabular-nums">{{ $this->periodTransactionStats['transaction_count'] }}</span> {{ __('transaksi') }}
                            <span class="mx-1 text-zinc-600">•</span>
                            {{ __('Rata-rata') }} <x-money :amount="$this->periodTransactionStats['average_amount']" class="font-medium text-zinc-300" />
                        </p>
                    </div>

                    <div class="mt-4 flex min-h-[30px] items-center border-t border-white/10 pt-3">
                        <span class="min-w-0 whitespace-nowrap text-xs text-zinc-400">
                            {{ __('Periode :start s/d :end', ['start' => $this->summary['period']['start'], 'end' => $this->summary['period']['end']]) }}
                        </span>
                    </div>
                </div>

                {{-- KPI 2: Laba Kotor & Margin + Radial Arc Gauge --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-3.5 2xl:p-5" data-test="kpi-gross-profit">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                                {{ __('Laba Kotor & Margin') }}
                            </span>
                            <span class="rounded-full p-2 text-emerald-400 bg-emerald-500/10">
                                <flux:icon name="arrow-trending-up" class="size-4" />
                            </span>
                        </div>

                        <div class="mt-3 flex items-center justify-between gap-3">
                            <div>
                                <span class="font-mono text-xl font-bold tracking-tight tabular-nums text-emerald-400 xl:text-2xl 2xl:text-[26px]" data-test="gross-profit-value">
                                    <x-money :amount="$this->summary['gross_profit']" />
                                </span>
                                <div class="mt-1 flex items-center gap-2 text-xs text-zinc-400">
                                    <span data-test="kpi-margin-percent">
                                        {{ __('Margin:') }}
                                        <span class="font-mono font-bold text-white tabular-nums" data-test="margin-percent-value">
                                            {{ $this->summary['gross_profit_margin_percent'] }}%
                                        </span>
                                    </span>
                                </div>
                            </div>

                            {{-- Radial Arc Gauge SVG --}}
                            <div
                                class="relative size-16 shrink-0"
                                x-data="marginGauge({{ $this->summary['gross_profit_margin_percent'] }}, {{ config('tatakula.default_target_margin_percentage', 35) }})"
                            >
                                <svg class="size-16 -rotate-90 transform" viewBox="0 0 80 80">
                                    <circle cx="40" cy="40" r="34" stroke="rgba(255,255,255,0.08)" stroke-width="7" fill="none" />
                                    <circle
                                        cx="40"
                                        cy="40"
                                        r="34"
                                        stroke="#10b981"
                                        stroke-width="7"
                                        stroke-linecap="round"
                                        fill="none"
                                        :stroke-dasharray="circumference"
                                        :stroke-dashoffset="offset"
                                    />
                                </svg>
                                <div class="absolute inset-0 flex items-center justify-center font-mono text-xs font-bold text-white tabular-nums">
                                    {{ (new \BcMath\Number($this->summary['gross_profit_margin_percent']))->round(0)->value }}%
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 flex min-h-[30px] items-center justify-between border-t border-white/10 pt-3 text-xs text-zinc-400" data-test="kpi-cogs">
                        <span>{{ __('HPP Riil:') }}</span>
                        <span class="font-mono font-semibold text-rose-400 tabular-nums" data-test="cogs-value">
                            <x-money :amount="$this->summary['cogs']" />
                        </span>
                    </div>
                </div>

                {{-- KPI 3: Piutang Kasbon Aktif --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-3.5 2xl:p-5" data-test="kpi-receivables">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                                {{ __('Total Piutang Berjalan') }}
                            </span>
                            <span class="rounded-full p-2 text-rose-400 bg-rose-500/10">
                                <flux:icon name="credit-card" class="size-4" />
                            </span>
                        </div>

                        <div class="mt-4 flex items-baseline">
                            <span class="font-mono text-2xl 2xl:text-3xl font-bold tracking-tight tabular-nums text-rose-400" data-test="receivables-value">
                                <x-money :amount="$this->summary['total_receivables']" />
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-400">
                            {{ __(':count debitur aktif', ['count' => $this->summary['active_debtors_count']]) }}
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-white/10 pt-3">
                        <div data-test="kpi-overdue">
                            <span class="inline-flex items-center gap-1 text-xs text-zinc-400">
                                <span class="font-mono font-bold text-white tabular-nums" data-test="overdue-count">
                                    {{ $this->summary['overdue_debtors_count'] }}
                                </span>
                                {{ __('lewat tempo') }}
                            </span>
                        </div>
                        <a
                            href="{{ route('ledger.index') }}"
                            wire:navigate
                            data-test="link-to-ledger"
                            class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/20"
                        >
                            {{ __('Buku Kasbon') }}
                            <flux:icon name="arrow-right" class="size-3" />
                        </a>
                    </div>
                </div>

                {{-- KPI 4: Nilai Inventaris Dapur --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-3.5 2xl:p-5" data-test="kpi-low-stock">
                    <div>
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">
                                {{ __('Nilai Inventaris Dapur') }}
                            </span>
                            <span class="rounded-full p-2 text-amber-400 bg-amber-500/10">
                                <flux:icon name="archive-box" class="size-4" />
                            </span>
                        </div>

                        <div class="mt-4 flex items-baseline">
                            <span class="font-mono text-xl font-bold tracking-tight tabular-nums text-white xl:text-2xl 2xl:text-[26px]">
                                <x-money :amount="$this->inventoryValuation['total_value'] ?? '0.00'" />
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-zinc-400">
                            {{ __(':count varian bahan baku tercatat', ['count' => $this->inventoryValuation['material_count'] ?? 0]) }}
                        </p>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-white/10 pt-3">
                        @php
                            $lowCount = $this->summary['inventory_summary']['low_stock_count'] + $this->summary['inventory_summary']['out_of_stock_count'];
                        @endphp
                        <div>
                            @if ($lowCount > 0)
                                <span class="liquid-glass-pill inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-xs font-semibold text-amber-300">
                                    <span class="size-1.5 rounded-full bg-amber-400"></span>
                                    <span data-test="low-stock-count">{{ $lowCount }}</span> {{ __('menipis') }}
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 text-xs text-emerald-400">
                                    <flux:icon name="check-circle" class="size-3.5" />
                                    {{ __('Stok Aman') }}
                                </span>
                            @endif
                        </div>
                        <a
                            href="{{ route('procurements.create') }}"
                            wire:navigate
                            data-test="link-to-procurements"
                            class="liquid-glass-pill inline-flex items-center gap-1 rounded-full px-3 py-1 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/20"
                        >
                            {{ __('Belanja Pasar') }}
                            <flux:icon name="arrow-right" class="size-3" />
                        </a>
                    </div>
                </div>
            </div>

            {{-- ROW 2: CHART 1 (TREN SPLINE HATCHED) & CHART 2 (DISTRIBUSI DOUGHNUT) --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 2xl:gap-5">
                {{-- Chart 1 (col-span-7): Tren Omzet, HPP & Laba Kotor --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5 lg:col-span-7" data-test="sales-trend-chart-widget">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <flux:heading size="lg" class="text-white font-bold">{{ __('Tren Omzet, HPP & Laba Kotor') }}</flux:heading>
                            <flux:text class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Omzet, HPP, dan laba kotor per hari.') }}</flux:text>
                        </div>

                        {{-- Segmented Pill 7 Hari | 30 Hari | 12 Bulan --}}
                        <div class="liquid-glass-pill inline-flex self-start rounded-full p-1 sm:self-auto">
                            <button
                                type="button"
                                wire:click="setTrendRange('7d')"
                                class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $trendRange === '7d' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                            >
                                {{ __('7 Hari') }}
                            </button>
                            <button
                                type="button"
                                wire:click="setTrendRange('30d')"
                                class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $trendRange === '30d' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                            >
                                {{ __('30 Hari') }}
                            </button>
                            <button
                                type="button"
                                wire:click="setTrendRange('12m')"
                                class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $trendRange === '12m' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                            >
                                {{ __('12 Bulan') }}
                            </button>
                        </div>
                    </div>

                    <div
                        class="relative mt-4 w-full min-w-0 h-60 sm:h-72 lg:h-80"
                        wire:ignore
                        data-chart="trend"
                        x-data="salesChart(@js($this->trendChartSeries))"
                        data-test="sales-chart-canvas-wrapper"
                    >
                        <canvas x-ref="canvas" data-test="sales-chart-canvas"></canvas>
                    </div>
                </div>

                {{-- Chart 2 (col-span-5): Distribusi Penjualan & Metode Bayar --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5 lg:col-span-5">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <flux:heading size="lg" class="text-white font-bold">{{ __('Distribusi Penjualan') }}</flux:heading>
                            <flux:text class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Porsi terjual per kategori dan metode bayar.') }}</flux:text>
                        </div>

                        {{-- Switcher Pill: Kategori Menu | Metode Bayar --}}
                        <div class="liquid-glass-pill inline-flex self-start rounded-full p-1 sm:self-auto">
                            <button
                                type="button"
                                wire:click="setDistributionMode('category')"
                                class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $distributionMode === 'category' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                            >
                                {{ __('Kategori') }}
                            </button>
                            <button
                                type="button"
                                wire:click="setDistributionMode('payment')"
                                class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $distributionMode === 'payment' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                            >
                                {{ __('Metode') }}
                            </button>
                        </div>
                    </div>

                    @php
                        $slices = $distributionMode === 'category'
                            ? ($this->salesDistribution['by_category'] ?? [])
                            : ($this->salesDistribution['by_payment'] ?? []);
                        $totalVal = $distributionMode === 'category'
                            ? ($this->salesDistribution['total_category'] ?? '0.00')
                            : ($this->salesDistribution['total_payment'] ?? '0.00');
                        $palette = ['#f59e0b', '#ea580c', '#10b981', '#38bdf8', '#f43f5e'];
                    @endphp

                    <div class="relative mt-4 flex items-center justify-center">
                        <div class="relative h-48 w-48">
                            <div class="size-full" wire:ignore data-chart="distribution" x-data="distributionChart(@js($slices))">
                                <canvas x-ref="canvas"></canvas>
                            </div>
                            <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                                <span class="text-[10px] uppercase tracking-wider text-zinc-400">{{ __('Total') }}</span>
                                <span class="font-mono text-sm font-bold tabular-nums text-white">
                                    <x-money :amount="$totalVal" />
                                </span>
                            </div>
                        </div>
                    </div>

                    {{-- Legenda Terstruktur --}}
                    <div class="mt-4 divide-y divide-white/5 border-t border-white/10 pt-2">
                        @forelse ($slices as $index => $slice)
                            <div wire:key="dist-slice-{{ $slice['key'] }}" class="flex items-center justify-between py-1.5 text-xs">
                                <div class="flex items-center gap-2">
                                    <span class="size-2.5 rounded-full" style="background-color: {{ $palette[$index % count($palette)] }};"></span>
                                    <span class="text-zinc-200">{{ $slice['label'] }}</span>
                                </div>
                                <div class="flex items-center gap-3">
                                    <span class="font-mono text-zinc-400 tabular-nums">{{ $slice['percent'] }}%</span>
                                    <span class="font-mono font-semibold text-white tabular-nums">
                                        <x-money :amount="$slice['value']" />
                                    </span>
                                </div>
                            </div>
                        @empty
                            <p class="py-4 text-center text-xs text-zinc-400 italic">
                                {{ __('Belum ada penjualan pada periode ini.') }}
                            </p>
                        @endforelse
                    </div>
                </div>
            </div>

            {{-- ROW 3: CHART 3 (TOP 5 PROGRESS), CHART 4 (ARUS KAS BAR), CHART 5 (MONITORING DAPUR) --}}
            <div class="grid grid-cols-1 gap-4 lg:grid-cols-12 2xl:gap-5" data-test="operational-kpi-cards">
                {{-- Chart 3 (col-span-4): Top 5 Menu Terlaris --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5 lg:col-span-4" data-test="top-selling-menus-widget">
                    <div>
                        <div class="flex items-center justify-between">
                            <div>
                                <flux:heading size="lg" class="text-white font-bold">{{ __('Top 5 Menu Terlaris') }}</flux:heading>
                                <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Porsi terjual dan margin tiap menu.') }}</flux:subheading>
                            </div>
                            <a href="{{ route('menus.index') }}" wire:navigate class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                                {{ __('Katalog') }}
                            </a>
                        </div>

                        @php
                            $maxQty = 1;
                            foreach ($this->topMenus as $m) {
                                $q = (float) $m['total_quantity'];
                                if ($q > $maxQty) $maxQty = $q;
                            }
                        @endphp

                        <div class="mt-5 space-y-4">
                            @forelse ($this->topMenus as $index => $item)
                                @php
                                    $pct = min(100, max(8, round(((float) $item['total_quantity'] / $maxQty) * 100)));
                                @endphp
                                <div wire:key="top-bar-{{ $item['menu_id'] }}" class="space-y-1.5">
                                    <div class="flex items-center justify-between text-xs">
                                        <div class="flex items-center gap-2">
                                            <span class="flex size-5 items-center justify-center rounded-full bg-white/10 font-mono text-[10px] font-bold text-amber-300">
                                                {{ $index + 1 }}
                                            </span>
                                            <span class="font-medium text-white">{{ $item['menu_name'] }}</span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <span class="liquid-glass-pill rounded-full px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-300 tabular-nums">
                                                {{ $item['margin_percent'] }}%
                                            </span>
                                            <span class="font-mono font-semibold text-zinc-300 tabular-nums">
                                                {{ (int) round((float) $item['total_quantity']) }} {{ __('porsi') }}
                                            </span>
                                        </div>
                                    </div>
                                    <div class="h-2 w-full overflow-hidden rounded-full bg-white/5">
                                        <div
                                            class="h-full rounded-full bg-gradient-to-r from-amber-500 to-orange-500 transition-all duration-500"
                                            style="width: {{ $pct }}%;"
                                        ></div>
                                    </div>
                                </div>
                            @empty
                                <p class="py-8 text-center text-xs text-zinc-400 italic" data-test="empty-top-menus">
                                    {{ __('Belum ada penjualan pada periode ini.') }}
                                </p>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-4 border-t border-white/10 pt-3 text-right">
                        <span class="text-[11px] text-zinc-400">{{ __('Angka persen adalah margin laba kotor.') }}</span>
                    </div>
                </div>

                {{-- Chart 4 (col-span-4): Arus Kas 7 Hari (Pemasukan vs Belanja) --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5 lg:col-span-4">
                    <div>
                        <div class="flex items-center justify-between">
                            <div>
                                <flux:heading size="lg" class="text-white font-bold">{{ __('Arus Kas Harian') }}</flux:heading>
                                <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Uang masuk dan belanja pasar, 7 hari terakhir.') }}</flux:subheading>
                            </div>
                            <span class="rounded-full p-2 text-emerald-400 bg-emerald-500/10">
                                <flux:icon name="arrows-right-left" class="size-4" />
                            </span>
                        </div>

                        <div
                            class="relative mt-4 w-full min-w-0 h-60 sm:h-72 lg:h-80"
                            wire:ignore
                            data-chart="cashFlow"
                            x-data="cashFlowChart(@js($this->cashFlowSeries))"
                        >
                            <canvas x-ref="canvas"></canvas>
                        </div>
                    </div>

                    <div class="mt-4 flex items-center justify-between border-t border-white/10 pt-3 text-xs">
                        <span class="inline-flex items-center gap-1.5 text-emerald-400">
                            <span class="size-2 rounded-full bg-emerald-500"></span>
                            {{ __('Pemasukan Riil') }}
                        </span>
                        <span class="inline-flex items-center gap-1.5 text-rose-400">
                            <span class="size-2 rounded-full bg-rose-500"></span>
                            {{ __('Belanja Dapur') }}
                        </span>
                    </div>
                </div>

                {{-- Chart 5 (col-span-4): Monitoring Dapur & Katering --}}
                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5 lg:col-span-4" data-test="today-catering-schedule-panel">
                    <div>
                        <div class="flex items-center justify-between">
                            <div>
                                <flux:heading size="lg" class="text-white font-bold">{{ __('Monitoring Dapur') }}</flux:heading>
                                <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Katering yang akan dikirim dan stok yang menipis.') }}</flux:subheading>
                            </div>
                            <a href="{{ route('catering.index') }}" wire:navigate class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                                {{ __('Jadwal') }}
                            </a>
                        </div>

                        {{-- Sub-seksi 1: Katering Hari Ini --}}
                        <div class="mt-4 space-y-2.5">
                            <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                                {{ __('Pesanan Hari Ini') }}
                            </span>
                            @forelse ($this->todayDeliveries->take(3) as $order)
                                <div wire:key="mon-cat-{{ $order->id }}" class="liquid-glass-pill flex items-center justify-between rounded-2xl p-2.5">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-1.5">
                                            <span class="font-mono text-xs font-bold text-amber-400">{{ $order->delivery_time }}</span>
                                            <span class="truncate text-xs font-semibold text-white">{{ $order->customer->name }}</span>
                                        </div>
                                        <p class="font-mono text-[10px] text-zinc-400">
                                            {{ (int) round((float) $order->total_pax) }} {{ __('pax') }} &bull; {{ $order->order->invoice_number }}
                                        </p>
                                    </div>
                                    <span class="liquid-glass-pill shrink-0 rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $order->production_status === \App\Enums\ProductionStatus::DELIVERED ? 'text-emerald-300' : ($order->production_status === \App\Enums\ProductionStatus::PREPARING ? 'text-amber-300' : 'text-zinc-300') }}">
                                        {{ $order->production_status->label() }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-2 text-xs text-zinc-400 italic" data-test="empty-today-deliveries">
                                    {{ __('Tidak ada katering dikirim hari ini.') }}
                                </p>
                            @endforelse
                        </div>

                        {{-- Sub-seksi 2: Bahan Baku Menipis --}}
                        <div class="mt-4 space-y-2 border-t border-white/10 pt-3">
                            <div class="flex items-center justify-between">
                                <span class="text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                                    {{ __('Bahan Baku Menipis') }}
                                </span>
                                <a href="{{ route('inventory.index') }}" wire:navigate class="text-[11px] text-amber-400 hover:underline">
                                    {{ __('Semua Bahan') }}
                                </a>
                            </div>

                            @forelse ($this->kitchenLowStockMaterials->take(3) as $mat)
                                <div wire:key="mon-mat-{{ $mat->id }}" class="flex items-center justify-between py-1 text-xs">
                                    <span class="truncate text-zinc-200">{{ $mat->name }}</span>
                                    <span class="font-mono font-bold tabular-nums {{ $mat->stockStatus() === 'out_of_stock' ? 'text-rose-400' : 'text-amber-400' }}">
                                        {{ $mat->current_stock }} {{ $mat->standard_unit }}
                                    </span>
                                </div>
                            @empty
                                <p class="py-1 text-xs text-emerald-400">
                                    {{ __('Semua stok bahan aman.') }}
                                </p>
                            @endforelse
                        </div>
                    </div>

                    <div class="mt-4 border-t border-white/10 pt-3">
                        <a
                            href="{{ route('inventory.index') }}"
                            wire:navigate
                            class="liquid-glass-pill flex w-full items-center justify-center gap-1 rounded-full py-1.5 text-xs font-semibold text-amber-300 transition hover:bg-amber-500/20"
                        >
                            {{ __('Lihat Stok Dapur') }}
                            <flux:icon name="arrow-right" class="size-3" />
                        </a>
                    </div>
                </div>
            </div>

            {{-- ROW 4: AKTIVITAS TRANSAKSI TERKINI --}}
            <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <flux:heading size="lg" class="text-white font-bold">{{ __('Aktivitas Transaksi Terkini') }}</flux:heading>
                        <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Penjualan kasir, katering, dan cicilan kasbon.') }}</flux:subheading>
                    </div>

                    {{-- Capsule Filter: Semua | POS Harian | Katering | Kasbon --}}
                    <div class="liquid-glass-pill inline-flex self-start rounded-full p-1 sm:self-auto">
                        <button
                            type="button"
                            wire:click="setTransactionsFilter('all')"
                            class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $transactionsFilter === 'all' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                        >
                            {{ __('Semua') }}
                        </button>
                        <button
                            type="button"
                            wire:click="setTransactionsFilter('pos')"
                            class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $transactionsFilter === 'pos' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                        >
                            {{ __('POS Harian') }}
                        </button>
                        <button
                            type="button"
                            wire:click="setTransactionsFilter('catering')"
                            class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $transactionsFilter === 'catering' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                        >
                            {{ __('Katering') }}
                        </button>
                        <button
                            type="button"
                            wire:click="setTransactionsFilter('kasbon')"
                            class="cursor-pointer rounded-full px-3 py-1 text-xs font-medium transition {{ $transactionsFilter === 'kasbon' ? 'bg-gradient-to-r from-amber-500 to-orange-500 text-white font-semibold shadow-[0_0_20px_rgba(245,158,11,0.45)] border border-amber-300/35' : 'text-white/80 hover:text-white font-medium transition-colors' }}"
                        >
                            {{ __('Kasbon') }}
                        </button>
                    </div>
                </div>

                <div class="mt-5 overflow-x-auto rounded-2xl border border-white/15 bg-zinc-950/60 shadow-xl backdrop-blur-xl">
                    <table class="w-full border-collapse text-sm text-zinc-200">
                        <thead class="bg-white/[0.06]">
                            <tr>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Nomor Struk') }}</th>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Waktu') }}</th>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Jenis Pesanan') }}</th>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Metode Bayar') }}</th>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Total Nominal') }}</th>
                                <th class="border border-white/15 px-3.5 py-3 text-center align-middle text-xs font-bold tracking-wider whitespace-nowrap text-zinc-200 uppercase">{{ __('Status Pelunasan') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->recentTransactions as $tx)
                                <tr wire:key="tx-row-{{ $tx->id }}" class="hover:bg-white/[0.03] transition-colors">
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle font-mono font-semibold text-white">
                                        {{ $tx->invoice_number }}
                                    </td>
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle font-mono text-zinc-300">
                                        {{ $tx->created_at->format('d/m H:i') }}
                                    </td>
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle whitespace-nowrap">
                                        <span class="liquid-glass-pill inline-flex items-center justify-center whitespace-nowrap shrink-0 rounded-full px-2.5 py-0.5 font-medium text-zinc-200">
                                            {{ $tx->order_type->label() }}
                                        </span>
                                    </td>
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle font-medium text-zinc-200">
                                        {{ $tx->payment_method->label() }}
                                    </td>
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle font-mono font-bold tabular-nums text-white">
                                        <x-money :amount="$tx->final_amount" />
                                    </td>
                                    <td class="border border-white/10 px-3.5 py-3 text-center align-middle whitespace-nowrap">
                                        <span class="liquid-glass-pill inline-flex items-center justify-center whitespace-nowrap shrink-0 rounded-full px-2.5 py-0.5 font-semibold {{ $tx->payment_status === \App\Enums\PaymentStatus::PAID ? 'text-emerald-300' : ($tx->payment_status === \App\Enums\PaymentStatus::PARTIAL ? 'text-amber-300' : 'text-rose-400') }}">
                                            {{ $tx->payment_status->label() }}
                                        </span>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="border border-white/10 px-3.5 py-8 text-center text-xs text-zinc-400 italic">
                                        {{ __('Tidak ada transaksi untuk filter ini.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    @endcan

    {{-- Kasir: katering siap kirim --}}
    @if ($this->isCashier)
        <div class="min-w-0 space-y-4 2xl:space-y-6" data-test="cashier-operational-view">
            {{-- Kartu Ringkasan Penjualan Hari Ini (Tanpa HPP & Laba) --}}
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 2xl:gap-4" data-test="cashier-kpi-cards">
                <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ __('Penjualan Hari Ini') }}</span>
                    <p class="mt-3 font-mono text-3xl font-bold tracking-tight tabular-nums text-white" data-test="cashier-revenue">
                        <x-money :amount="$this->cashierMetrics['revenue'] ?? '0.00'" />
                    </p>
                    <flux:text class="mt-1 text-xs text-zinc-400">{{ __('Total omzet shift Anda hari ini') }}</flux:text>
                </div>

                <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ __('Total Transaksi') }}</span>
                    <p class="mt-3 font-mono text-3xl font-bold tracking-tight tabular-nums text-white" data-test="cashier-order-count">
                        {{ $this->cashierMetrics['order_count'] ?? 0 }}
                    </p>
                    <flux:text class="mt-1 text-xs text-zinc-400">{{ __('Struk transaksi selesai') }}</flux:text>
                </div>

                <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5">
                    <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ __('Rincian Warung') }}</span>
                    <p class="mt-3 font-mono text-base font-semibold tabular-nums text-zinc-200">
                        {{ $this->cashierMetrics['dine_in_count'] ?? 0 }} {{ __('Dine In') }} / {{ $this->cashierMetrics['takeaway_count'] ?? 0 }} {{ __('Bungkus') }}
                    </p>
                    <flux:text class="mt-1 text-xs text-zinc-400">{{ __('Makan di tempat & bawa pulang') }}</flux:text>
                </div>

                <div class="liquid-glass flex min-w-0 flex-col justify-between rounded-3xl p-4 2xl:p-5">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-zinc-400">{{ __('Terminal Kasir') }}</span>
                        <p class="mt-1 text-xs text-zinc-400">{{ __('Buka layar transaksi cepat') }}</p>
                    </div>
                    <a
                        href="{{ route('pos') }}"
                        wire:navigate
                        class="liquid-glass-pill mt-3 inline-flex items-center justify-center rounded-full bg-gradient-to-r from-amber-500 to-orange-500 px-4 py-2 text-xs font-semibold text-white shadow-[0_0_16px_rgba(245,158,11,0.4)] transition hover:opacity-95"
                        data-test="btn-open-pos"
                    >
                        {{ __('Buka Kasir (F2)') }}
                    </a>
                </div>
            </div>

            {{-- Jadwal Pesanan Katering Hari Ini (Siap Kirim) --}}
            <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5" data-test="cashier-catering-deliveries">
                <div class="flex items-center justify-between">
                    <div>
                        <flux:heading size="lg" class="text-white font-bold">{{ __('Jadwal Katering Siap Kirim Hari Ini') }}</flux:heading>
                        <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Periksa jadwal kirim dan pelunasan pembayaran katering.') }}</flux:subheading>
                    </div>
                    <a href="{{ route('catering.index') }}" wire:navigate class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                        {{ __('Buka Pesanan Katering') }}
                    </a>
                </div>

                <div class="mt-5 divide-y divide-white/5">
                    @forelse ($this->todayDeliveries as $order)
                        <div wire:key="cashier-catering-{{ $order->id }}" class="flex items-center justify-between py-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-amber-400">
                                        {{ $order->delivery_time }}
                                    </span>
                                    <span class="text-sm font-semibold text-white">
                                        {{ $order->customer->name }}
                                    </span>
                                    <span class="liquid-glass-pill rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $order->receivableStatus()->badgeClasses() }}">
                                        {{ $order->receivableStatus()->label() }}
                                    </span>
                                </div>
                                <p class="text-xs text-zinc-400 truncate max-w-md">{{ $order->delivery_address }}</p>
                            </div>
                            <div class="text-right">
                                <span class="liquid-glass-pill rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->production_status === \App\Enums\ProductionStatus::DELIVERED ? 'text-emerald-300' : 'text-amber-300' }}">
                                    {{ $order->production_status->label() }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-400 italic">
                            {{ __('Tidak ada katering dikirim hari ini.') }}
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

    {{-- Dapur: antrean produksi dan stok kritis --}}
    @if ($this->isKitchen)
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 2xl:gap-6" data-test="kitchen-operational-view">
            {{-- Antrean Produksi Katering --}}
            <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5" data-test="kitchen-production-queue">
                <div class="flex items-center justify-between">
                    <div>
                        <flux:heading size="lg" class="text-white font-bold">{{ __('Antrean Produksi Katering') }}</flux:heading>
                        <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Pesanan mendatang yang perlu dipersiapkan dapur.') }}</flux:subheading>
                    </div>
                    <a href="{{ route('catering.index') }}" wire:navigate class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                        {{ __('Lihat Katering') }}
                    </a>
                </div>

                <div class="mt-5 divide-y divide-white/5">
                    @forelse ($this->kitchenQueue as $order)
                        <div wire:key="kitchen-queue-{{ $order->id }}" class="flex items-center justify-between py-3">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-bold text-amber-400">
                                        {{ $order->event_date->format('d/m/Y') }} &bull; {{ $order->delivery_time }}
                                    </span>
                                    <span class="text-sm font-semibold text-white">
                                        {{ $order->customer->name }}
                                    </span>
                                </div>
                                <p class="font-mono text-xs text-zinc-400">
                                    {{ (int) round((float) $order->total_pax) }} {{ __('pax') }} &bull; {{ $order->order->invoice_number }}
                                </p>
                            </div>
                            <div class="text-right">
                                <span class="liquid-glass-pill rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $order->production_status === \App\Enums\ProductionStatus::PREPARING ? 'text-amber-300' : 'text-zinc-300' }}">
                                    {{ $order->production_status->label() }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-zinc-400 italic" data-test="empty-kitchen-queue">
                            {{ __('Belum ada katering yang perlu disiapkan.') }}
                        </p>
                    @endforelse
                </div>
            </div>

            {{-- Peringatan Stok Bahan Baku Dapur Kritis --}}
            <div class="liquid-glass min-w-0 rounded-3xl p-4 2xl:p-5" data-test="kitchen-critical-stock">
                <div class="flex items-center justify-between">
                    <div>
                        <flux:heading size="lg" class="text-white font-bold">{{ __('Bahan Baku Menipis & Habis') }}</flux:heading>
                        <flux:subheading class="min-w-0 whitespace-nowrap text-[11px] tracking-tight text-zinc-400 2xl:text-xs">{{ __('Stok di bawah batas minimum, perlu segera dibeli.') }}</flux:subheading>
                    </div>
                    <a href="{{ route('inventory.index') }}" wire:navigate class="text-xs font-semibold text-amber-400 hover:text-amber-300">
                        {{ __('Inventaris') }}
                    </a>
                </div>

                <div class="mt-5 divide-y divide-white/5">
                    @forelse ($this->kitchenLowStockMaterials as $mat)
                        <div wire:key="kitchen-mat-{{ $mat->id }}" class="flex items-center justify-between py-3">
                            <div>
                                <p class="text-sm font-semibold text-white">{{ $mat->name }}</p>
                                <p class="font-mono text-xs text-zinc-400">
                                    {{ __('Min: :min :unit', ['min' => $mat->min_stock, 'unit' => $mat->standard_unit]) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="font-mono text-sm font-bold tabular-nums {{ $mat->stockStatus() === 'out_of_stock' ? 'text-rose-400' : 'text-amber-400' }}">
                                    {{ $mat->current_stock }} {{ $mat->standard_unit }}
                                </p>
                                <span class="liquid-glass-pill rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $mat->stockStatus() === 'out_of_stock' ? 'text-rose-300' : 'text-amber-300' }}">
                                    {{ $mat->stockStatusLabel() }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="py-6 text-center text-xs text-emerald-400" data-test="empty-kitchen-stock">
                            {{ __('Semua stok bahan aman.') }}
                        </p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
</div>
