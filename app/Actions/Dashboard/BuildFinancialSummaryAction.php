<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\MarginStatus;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BuildFinancialSummaryAction
{
    /**
     * Hitung ringkasan analitik finansial & operasional dalam rentang tanggal.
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
     * }
     */
    public function execute(CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->endOfDay();

        // 1. Omzet penjualan (orders COMPLETED) via SUM aggregate di SQL
        $revenueNum = $this->decimal(Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$start, $end])
            ->sum('final_amount'));

        // 2. HPP riil (COGS) = SUM(order_items.unit_hpp * order_items.quantity)
        $cogsNum = $this->decimal(OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(order_items.unit_hpp * order_items.quantity), 0) as total_cogs')
            ->value('total_cogs'));

        // 3. Laba kotor (Gross Profit = Omzet - HPP) & margin %
        $grossProfitNum = $revenueNum->sub($cogsNum)->round(2);

        $marginPercent = '0.00';
        if ($revenueNum->compare(new Number('0')) > 0) {
            $marginPercent = $grossProfitNum
                ->div($revenueNum, 6)
                ->mul(new Number('100'))
                ->round(2)
                ->value;
        }

        // 4. Agregasi piutang kasbon aktif (posisi saldo saat ini, non-timeboxed)
        $totalReceivablesNum = $this->decimal(Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->sum('current_balance'));

        $activeDebtorsCount = Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->count();

        // Debitur overdue: pelanggan aktif yang memiliki catering_orders belum lunas dan due_date < today
        $todayStr = today()->toDateString();
        $overdueDebtorsCount = Customer::query()
            ->where('is_active', true)
            ->where('current_balance', '>', 0)
            ->whereHas('cateringOrders', function (Builder $q) use ($todayStr): void {
                $q->where('remaining_balance', '>', 0)
                    ->whereNotNull('due_date')
                    ->whereDate('due_date', '<', $todayStr);
            })
            ->count();

        // 5. Top 5 menu terlaris dalam rentang tanggal
        /** @var list<object{menu_id: int|string, menu_code: string, menu_name: string, total_qty: string|float|int, total_rev: string|float|int}> $topRows */
        $topRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select([
                'menus.id as menu_id',
                'menus.code as menu_code',
                'menus.name as menu_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal_price) as total_rev'),
            ])
            ->groupBy(['menus.id', 'menus.code', 'menus.name'])
            ->orderByDesc(DB::raw('SUM(order_items.quantity)'))
            ->limit(5)
            ->get()
            ->all();

        $topSellingMenus = array_map(function (object $row): array {
            return [
                'menu_id' => (int) $row->menu_id,
                'menu_code' => (string) $row->menu_code,
                'menu_name' => (string) $row->menu_name,
                'total_quantity' => $this->decimal($row->total_qty)->value,
                'total_revenue' => $this->decimal($row->total_rev)->value,
            ];
        }, $topRows);

        // 6. Menu margin kritis (WARNING / DANGER)
        $criticalMenus = Menu::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Menu $m): bool => $m->margin_status !== MarginStatus::SAFE)
            ->values();

        // 7. Status inventaris dapur
        $rawMaterials = RawMaterial::query()->orderBy('name')->get();
        $safeCount = 0;
        $lowStockCount = 0;
        $outOfStockCount = 0;

        foreach ($rawMaterials as $mat) {
            match ($mat->stockStatus()) {
                'out_of_stock' => $outOfStockCount++,
                'low_stock' => $lowStockCount++,
                default => $safeCount++,
            };
        }

        $lowStockMaterials = $rawMaterials->filter(
            fn (RawMaterial $m): bool => $m->stockStatus() !== 'safe'
        )->values();

        // 8. Katering mendatang (hari ini & pending produksi)
        $todayDeliveriesCount = CateringOrder::query()
            ->whereDate('event_date', $todayStr)
            ->count();

        $pendingProductionCount = CateringOrder::query()
            ->whereIn('production_status', [ProductionStatus::PENDING, ProductionStatus::PREPARING])
            ->count();

        $upcomingOrders = CateringOrder::query()
            ->with(['customer', 'order'])
            ->whereDate('event_date', '>=', $todayStr)
            ->orderBy('event_date')
            ->orderBy('delivery_time')
            ->limit(5)
            ->get();

        return [
            'period' => [
                'start' => $start->toDateString(),
                'end' => $end->toDateString(),
            ],
            'revenue' => $revenueNum->value,
            'cogs' => $cogsNum->value,
            'gross_profit' => $grossProfitNum->value,
            'gross_profit_margin_percent' => $marginPercent,
            'total_receivables' => $totalReceivablesNum->value,
            'active_debtors_count' => $activeDebtorsCount,
            'overdue_debtors_count' => $overdueDebtorsCount,
            'top_selling_menus' => $topSellingMenus,
            'critical_margin_menus' => new Collection($criticalMenus->all()),
            'critical_margin_count' => $criticalMenus->count(),
            'inventory_summary' => [
                'safe_count' => $safeCount,
                'low_stock_count' => $lowStockCount,
                'out_of_stock_count' => $outOfStockCount,
                'low_stock_materials' => new Collection($lowStockMaterials->all()),
            ],
            'upcoming_catering' => [
                'today_deliveries_count' => $todayDeliveriesCount,
                'pending_production_count' => $pendingProductionCount,
                'upcoming_orders' => $upcomingOrders,
            ],
        ];
    }

    private function decimal(mixed $value): Number
    {
        return (new Number(is_numeric($value) ? (string) $value : '0'))->round(2);
    }
}
