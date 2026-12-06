<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Actions\Dashboard\BuildCashFlowSeriesAction;
use App\Actions\Dashboard\BuildDailySalesSeriesAction;
use App\Actions\Dashboard\BuildFinancialSummaryAction;
use App\Actions\Dashboard\BuildInventoryValuationAction;
use App\Actions\Dashboard\BuildKpiTrendAction;
use App\Actions\Dashboard\BuildRecentTransactionsAction;
use App\Actions\Dashboard\BuildSalesDistributionAction;
use App\Actions\Dashboard\BuildSalesTrendSeriesAction;
use App\Actions\Dashboard\BuildTopMenusAction;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\ProductionStatus;
use App\Enums\UserRole;
use App\Models\CateringOrder;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\User;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read User|null $user
 * @property-read bool $isOwner
 * @property-read bool $isCashier
 * @property-read bool $isKitchen
 * @property-read array{start: CarbonImmutable, end: CarbonImmutable} $resolvedPeriod
 * @property-read array{
 *     period: array{start: string, end: string},
 *     revenue: numeric-string,
 *     cogs: numeric-string,
 *     gross_profit: numeric-string,
 *     gross_profit_margin_percent: numeric-string,
 *     total_receivables: numeric-string,
 *     active_debtors_count: int,
 *     overdue_debtors_count: int,
 *     top_selling_menus: list<array{menu_id: int, menu_code: string, menu_name: string, total_quantity: numeric-string, total_revenue: numeric-string}>,
 *     critical_margin_menus: Collection<int, Menu>,
 *     critical_margin_count: int,
 *     inventory_summary: array{safe_count: int, low_stock_count: int, out_of_stock_count: int, low_stock_materials: Collection<int, RawMaterial>},
 *     upcoming_catering: array{today_deliveries_count: int, pending_production_count: int, upcoming_orders: Collection<int, CateringOrder>}
 * }|null $summary
 * @property-read array{transaction_count: int, average_amount: numeric-string} $periodTransactionStats
 * @property-read list<array{
 *     date: string,
 *     label: string,
 *     order_count: int,
 *     revenue: numeric-string,
 *     cogs: numeric-string,
 *     gross_profit: numeric-string
 * }> $salesSeries
 * @property-read array{
 *     previous_revenue: numeric-string,
 *     revenue_change_percent: numeric-string|null,
 *     sparkline: list<numeric-string>
 * }|null $kpiTrend
 * @property-read array{
 *     total_value: numeric-string,
 *     material_count: int,
 *     low_stock_count: int
 * }|null $inventoryValuation
 * @property-read list<array{
 *     date: string,
 *     label: string,
 *     order_count: int,
 *     revenue: numeric-string,
 *     cogs: numeric-string,
 *     gross_profit: numeric-string
 * }> $trendChartSeries
 * @property-read array{
 *     by_category: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
 *     by_payment: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
 *     total_category: numeric-string,
 *     total_payment: numeric-string
 * }|null $salesDistribution
 * @property-read list<array{
 *     date: string,
 *     label: string,
 *     income: numeric-string,
 *     expense: numeric-string
 * }> $cashFlowSeries
 * @property-read list<array{
 *     menu_id: int,
 *     menu_name: string,
 *     total_quantity: numeric-string,
 *     total_revenue: numeric-string,
 *     margin_percent: numeric-string
 * }> $topMenus
 * @property-read Collection<int, Order> $recentTransactions
 * @property-read array{
 *     order_count: int,
 *     revenue: numeric-string,
 *     dine_in_count: int,
 *     takeaway_count: int,
 *     catering_count: int
 * }|null $cashierMetrics
 * @property-read Collection<int, CateringOrder> $todayDeliveries
 * @property-read Collection<int, CateringOrder> $kitchenQueue
 * @property-read Collection<int, RawMaterial> $kitchenLowStockMaterials
 */
#[Title('Dasbor Eksekutif & Operasional')]
class DashboardOverview extends Component
{
    /**
     * Pilihan periode KPI: today, week, month, custom.
     */
    public string $period = 'today';

    public string $customStartDate = '';

    public string $customEndDate = '';

    /**
     * Rentang waktu grafik tren omzet: 7d, 30d, 12m.
     */
    public string $trendRange = '30d';

    /**
     * Mode diagram distribusi penjualan: category | payment.
     */
    public string $distributionMode = 'category';

    /**
     * Filter jenis transaksi terkini: all | pos | catering | kasbon.
     */
    public string $transactionsFilter = 'all';

    public function mount(): void
    {
        $today = now()->toDateString();
        $this->customStartDate = $today;
        $this->customEndDate = $today;
    }

    public function setPeriod(string $period): void
    {
        if (! in_array($period, ['today', 'week', 'month', 'custom'], true)) {
            return;
        }

        $this->period = $period;

        if ($period !== 'custom') {
            $today = now()->toDateString();
            $this->customStartDate = $today;
            $this->customEndDate = $today;
            $this->resetValidation();
        }

        $this->dispatchChartData();
    }

    public function setTrendRange(string $range): void
    {
        if (in_array($range, ['7d', '30d', '12m'], true)) {
            $this->trendRange = $range;
            $this->dispatchChartData();
        }
    }

    public function setDistributionMode(string $mode): void
    {
        if (in_array($mode, ['category', 'payment'], true)) {
            $this->distributionMode = $mode;
            $this->dispatchChartData();
        }
    }

    public function setTransactionsFilter(string $filter): void
    {
        if (in_array($filter, ['all', 'pos', 'catering', 'kasbon'], true)) {
            $this->transactionsFilter = $filter;
        }
    }

    /**
     * Terapkan rentang tanggal custom sekaligus: satu commit Livewire, KPI dan diagram ikut dihitung ulang.
     */
    public function applyCustomRange(string $start, string $end): void
    {
        $startDate = CarbonImmutable::parse($start)->startOfDay();
        $endDate = CarbonImmutable::parse($end)->endOfDay();

        if ($endDate->isBefore($startDate)) {
            [$startDate, $endDate] = [$endDate->startOfDay(), $startDate->endOfDay()];
        }

        $this->period = 'custom';
        $this->customStartDate = $startDate->toDateString();
        $this->customEndDate = $endDate->toDateString();
        $this->resetValidation();
        $this->dispatchChartData();
    }

    public function updatedCustomStartDate(): void
    {
        $this->validateCustomDates();
        $this->dispatchChartData();
    }

    public function updatedCustomEndDate(): void
    {
        $this->validateCustomDates();
        $this->dispatchChartData();
    }

    /**
     * Data tiga diagram yang bergantung pada filter. Hanya merangkai computed yang sudah ada.
     *
     * @return array{trend: list<array<string, mixed>>, distribution: list<array<string, mixed>>, cashFlow: list<array<string, mixed>>}
     */
    public function getChartData(): array
    {
        $distribution = $this->salesDistribution;

        return [
            'trend' => $this->trendChartSeries,
            'distribution' => $this->distributionMode === 'category'
                ? ($distribution['by_category'] ?? [])
                : ($distribution['by_payment'] ?? []),
            'cashFlow' => $this->cashFlowSeries,
        ];
    }

    private function dispatchChartData(): void
    {
        unset(
            $this->trendChartSeries,
            $this->salesDistribution,
            $this->cashFlowSeries,
            $this->periodTransactionStats
        );

        $this->dispatch('dashboard-charts-updated', payload: $this->getChartData());
    }

    private function validateCustomDates(): void
    {
        if ($this->period !== 'custom') {
            return;
        }

        $this->validate([
            'customStartDate' => ['required', 'date'],
            'customEndDate' => ['required', 'date', 'after_or_equal:customStartDate'],
        ], [
            'customStartDate.required' => __('Tanggal awal wajib diisi.'),
            'customEndDate.required' => __('Tanggal akhir wajib diisi.'),
            'customEndDate.after_or_equal' => __('Tanggal akhir harus sama atau setelah tanggal awal.'),
        ]);
    }

    #[Computed]
    public function user(): ?User
    {
        $u = auth()->user();

        return $u instanceof User ? $u : null;
    }

    #[Computed]
    public function isOwner(): bool
    {
        return Gate::allows('view-financials');
    }

    #[Computed]
    public function isCashier(): bool
    {
        return $this->user?->role === UserRole::CASHIER;
    }

    #[Computed]
    public function isKitchen(): bool
    {
        return $this->user?->role === UserRole::KITCHEN;
    }

    /**
     * Resolusi rentang tanggal awal dan akhir (inklusif).
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    #[Computed]
    public function resolvedPeriod(): array
    {
        $now = CarbonImmutable::now();

        return match ($this->period) {
            'week' => [
                'start' => $now->startOfWeek(),
                'end' => $now->endOfWeek(),
            ],
            'month' => [
                'start' => $now->startOfMonth(),
                'end' => $now->endOfMonth(),
            ],
            'custom' => $this->resolveCustomPeriod($now),
            default => [
                'start' => $now->startOfDay(),
                'end' => $now->endOfDay(),
            ],
        };
    }

    /**
     * @return array{start: CarbonImmutable, end: CarbonImmutable}
     */
    private function resolveCustomPeriod(CarbonImmutable $fallback): array
    {
        try {
            if ($this->customStartDate === '' || $this->customEndDate === '') {
                return ['start' => $fallback->startOfDay(), 'end' => $fallback->endOfDay()];
            }

            $start = CarbonImmutable::parse($this->customStartDate)->startOfDay();
            $end = CarbonImmutable::parse($this->customEndDate)->endOfDay();

            if ($end->isBefore($start)) {
                return ['start' => $fallback->startOfDay(), 'end' => $fallback->endOfDay()];
            }

            return ['start' => $start, 'end' => $end];
        } catch (\Throwable) {
            return ['start' => $fallback->startOfDay(), 'end' => $fallback->endOfDay()];
        }
    }

    /**
     * Ringkasan finansial & metrik agregat (HANYA dieksekusi jika user memiliki gate view-financials).
     *
     * @return array{
     *     period: array{start: string, end: string},
     *     revenue: numeric-string,
     *     cogs: numeric-string,
     *     gross_profit: numeric-string,
     *     gross_profit_margin_percent: numeric-string,
     *     total_receivables: numeric-string,
     *     active_debtors_count: int,
     *     overdue_debtors_count: int,
     *     top_selling_menus: list<array{menu_id: int, menu_code: string, menu_name: string, total_quantity: numeric-string, total_revenue: numeric-string}>,
     *     critical_margin_menus: Collection<int, Menu>,
     *     critical_margin_count: int,
     *     inventory_summary: array{safe_count: int, low_stock_count: int, out_of_stock_count: int, low_stock_materials: Collection<int, RawMaterial>},
     *     upcoming_catering: array{today_deliveries_count: int, pending_production_count: int, upcoming_orders: Collection<int, CateringOrder>}
     * }|null
     */
    #[Computed]
    public function summary(): ?array
    {
        if (! $this->isOwner) {
            return null;
        }

        $bounds = $this->resolvedPeriod;

        return resolve(BuildFinancialSummaryAction::class)->execute($bounds['start'], $bounds['end']);
    }

    /**
     * Metrik transaksi penjualan pada periode aktif: jumlah transaksi selesai dan rata-rata nilai transaksi.
     *
     * @return array{transaction_count: int, average_amount: numeric-string}
     */
    #[Computed]
    public function periodTransactionStats(): array
    {
        if (! $this->isOwner) {
            return [
                'transaction_count' => 0,
                'average_amount' => '0.00',
            ];
        }

        $bounds = $this->resolvedPeriod;

        $orderCount = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$bounds['start'], $bounds['end']])
            ->count();

        if ($orderCount === 0) {
            return [
                'transaction_count' => 0,
                'average_amount' => '0.00',
            ];
        }

        $revenue = $this->summary['revenue'] ?? '0.00';
        $average = (new Number($revenue))->div(new Number((string) $orderCount), 2)->value;

        return [
            'transaction_count' => $orderCount,
            'average_amount' => $average,
        ];
    }

    /**
     * Seri 30 hari penjualan (kompatibilitas pengujian awal).
     *
     * @return list<array{
     *     date: string,
     *     label: string,
     *     order_count: int,
     *     revenue: numeric-string,
     *     cogs: numeric-string,
     *     gross_profit: numeric-string
     * }>
     */
    #[Computed]
    public function salesSeries(): array
    {
        if (! $this->isOwner) {
            return [];
        }

        return resolve(BuildDailySalesSeriesAction::class)->execute($this->resolvedPeriod['end'], 30);
    }

    /**
     * Tren omzet periode terpilih vs periode sebelumnya + sparkline 7 titik.
     *
     * @return array{
     *     previous_revenue: numeric-string,
     *     revenue_change_percent: numeric-string|null,
     *     sparkline: list<numeric-string>
     * }|null
     */
    #[Computed]
    public function kpiTrend(): ?array
    {
        if (! $this->isOwner || $this->summary === null) {
            return null;
        }

        $bounds = $this->resolvedPeriod;

        return resolve(BuildKpiTrendAction::class)->execute(
            $bounds['start'],
            $bounds['end'],
            $this->summary['revenue']
        );
    }

    /**
     * Penilaian total nilai inventaris dapur.
     *
     * @return array{
     *     total_value: numeric-string,
     *     material_count: int,
     *     low_stock_count: int
     * }|null
     */
    #[Computed]
    public function inventoryValuation(): ?array
    {
        if (! $this->isOwner) {
            return null;
        }

        return resolve(BuildInventoryValuationAction::class)->execute();
    }

    /**
     * Seri tren omzet dinamis (7d, 30d, 12m) untuk Chart 1.
     *
     * @return list<array{
     *     date: string,
     *     label: string,
     *     order_count: int,
     *     revenue: numeric-string,
     *     cogs: numeric-string,
     *     gross_profit: numeric-string
     * }>
     */
    #[Computed]
    public function trendChartSeries(): array
    {
        if (! $this->isOwner) {
            return [];
        }

        return resolve(BuildSalesTrendSeriesAction::class)->execute(now(), $this->trendRange);
    }

    /**
     * Distribusi penjualan per kategori dan metode bayar untuk Chart 2.
     *
     * @return array{
     *     by_category: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
     *     by_payment: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
     *     total_category: numeric-string,
     *     total_payment: numeric-string
     * }|null
     */
    #[Computed]
    public function salesDistribution(): ?array
    {
        if (! $this->isOwner) {
            return null;
        }

        $bounds = $this->resolvedPeriod;

        return resolve(BuildSalesDistributionAction::class)->execute($bounds['start'], $bounds['end']);
    }

    /**
     * Arus kas 7 hari terakhir: Pemasukan vs Pengeluaran belanja untuk Chart 4.
     *
     * @return list<array{
     *     date: string,
     *     label: string,
     *     income: numeric-string,
     *     expense: numeric-string
     * }>
     */
    #[Computed]
    public function cashFlowSeries(): array
    {
        if (! $this->isOwner) {
            return [];
        }

        return resolve(BuildCashFlowSeriesAction::class)->execute(now(), 7);
    }

    /**
     * Top 5 menu terlaris beserta margin realisasi untuk Chart 3.
     *
     * @return list<array{
     *     menu_id: int,
     *     menu_name: string,
     *     total_quantity: numeric-string,
     *     total_revenue: numeric-string,
     *     margin_percent: numeric-string
     * }>
     */
    #[Computed]
    public function topMenus(): array
    {
        if (! $this->isOwner) {
            return [];
        }

        $bounds = $this->resolvedPeriod;

        return resolve(BuildTopMenusAction::class)->execute($bounds['start'], $bounds['end'], 5);
    }

    /**
     * Aktivitas transaksi terkini (POS, katering, kasbon) untuk Row 4.
     *
     * @return Collection<int, Order>
     */
    #[Computed]
    public function recentTransactions(): Collection
    {
        if (! $this->isOwner) {
            return new Collection;
        }

        return resolve(BuildRecentTransactionsAction::class)->execute($this->transactionsFilter, 8);
    }

    /**
     * Metrik operasional kasir (hari ini): omzet, jumlah order, rincian tipe pesanan.
     * Tidak menyertakan HPP, laba kotor, atau piutang.
     *
     * @return array{
     *     order_count: int,
     *     revenue: numeric-string,
     *     dine_in_count: int,
     *     takeaway_count: int,
     *     catering_count: int
     * }|null
     */
    #[Computed]
    public function cashierMetrics(): ?array
    {
        if (! $this->isCashier && ! $this->isOwner) {
            return null;
        }

        $todayStart = now()->startOfDay();
        $todayEnd = now()->endOfDay();

        $query = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$todayStart, $todayEnd]);

        if ($this->isCashier && $this->user !== null) {
            $query->where('cashier_user_id', $this->user->id);
        }

        $orders = $query->get(['id', 'order_type', 'final_amount']);

        $totalRev = new Number('0.00');
        $dineIn = 0;
        $takeaway = 0;
        $catering = 0;

        foreach ($orders as $ord) {
            $totalRev = $totalRev->add(new Number($ord->final_amount));
            match ($ord->order_type) {
                OrderType::DINE_IN => $dineIn++,
                OrderType::TAKEAWAY => $takeaway++,
                OrderType::CATERING => $catering++,
            };
        }

        return [
            'order_count' => $orders->count(),
            'revenue' => $totalRev->round(2)->value,
            'dine_in_count' => $dineIn,
            'takeaway_count' => $takeaway,
            'catering_count' => $catering,
        ];
    }

    /**
     * Pesanan katering hari ini (untuk kasir siap kirim dan owner).
     *
     * @return Collection<int, CateringOrder>
     */
    #[Computed]
    public function todayDeliveries(): Collection
    {
        return CateringOrder::query()
            ->with(['customer', 'order'])
            ->whereDate('event_date', now()->toDateString())
            ->orderBy('delivery_time')
            ->get();
    }

    /**
     * Antrean produksi katering (untuk kitchen & owner): pesanan yang belum terkirim.
     *
     * @return Collection<int, CateringOrder>
     */
    #[Computed]
    public function kitchenQueue(): Collection
    {
        return CateringOrder::query()
            ->with(['customer', 'order'])
            ->whereIn('production_status', [ProductionStatus::PENDING, ProductionStatus::PREPARING])
            ->whereDate('event_date', '>=', now()->toDateString())
            ->orderBy('event_date')
            ->orderBy('delivery_time')
            ->limit(10)
            ->get();
    }

    /**
     * Daftar bahan baku dapur kritis (habis & menipis) untuk kitchen & owner.
     *
     * @return Collection<int, RawMaterial>
     */
    #[Computed]
    public function kitchenLowStockMaterials(): Collection
    {
        return RawMaterial::query()
            ->lowStock()
            ->orderBy('name')
            ->get();
    }

    public function render(): View
    {
        return view('livewire.dashboard.dashboard-overview');
    }
}
