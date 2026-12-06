<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BuildSalesTrendSeriesAction
{
    /**
     * Susun seri tren penjualan, HPP, dan laba kotor.
     * Mendukung rentang:
     * - '7d' : 7 hari harian
     * - '30d': 30 hari harian (default)
     * - '12m': 12 bulan bulanan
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
    public function execute(?CarbonInterface $endDate = null, string $range = '30d'): array
    {
        $end = CarbonImmutable::instance($endDate ?? now())->endOfDay();

        return match ($range) {
            '7d' => $this->buildDailySeries($end, 7),
            '12m' => $this->buildMonthlySeries($end, 12),
            default => $this->buildDailySeries($end, 30),
        };
    }

    /**
     * @return list<array{
     *     date: string,
     *     label: string,
     *     order_count: int,
     *     revenue: numeric-string,
     *     cogs: numeric-string,
     *     gross_profit: numeric-string
     * }>
     */
    private function buildDailySeries(CarbonImmutable $end, int $days): array
    {
        $start = $end->subDays($days - 1)->startOfDay();

        /** @var list<object{sales_date: string, total_orders: int|string, total_revenue: string|float|int}> $revenueRows */
        $revenueRows = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$start, $end])
            ->select([
                DB::raw('DATE(created_at) as sales_date'),
                DB::raw('COUNT(id) as total_orders'),
                DB::raw('SUM(final_amount) as total_revenue'),
            ])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->get()
            ->all();

        /** @var array<string, array{orders: int, revenue: Number}> $revenueByDate */
        $revenueByDate = [];
        foreach ($revenueRows as $row) {
            $revenueByDate[(string) $row->sales_date] = [
                'orders' => (int) $row->total_orders,
                'revenue' => $this->decimal($row->total_revenue),
            ];
        }

        /** @var list<object{cogs_date: string, total_cogs: string|float|int}> $cogsRows */
        $cogsRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select([
                DB::raw('DATE(orders.created_at) as cogs_date'),
                DB::raw('SUM(order_items.unit_hpp * order_items.quantity) as total_cogs'),
            ])
            ->groupBy(DB::raw('DATE(orders.created_at)'))
            ->get()
            ->all();

        /** @var array<string, Number> $cogsByDate */
        $cogsByDate = [];
        foreach ($cogsRows as $row) {
            $cogsByDate[(string) $row->cogs_date] = $this->decimal($row->total_cogs);
        }

        $series = [];
        $cursor = $start;
        for ($i = 0; $i < $days; $i++) {
            $dateStr = $cursor->toDateString();
            $orderData = $revenueByDate[$dateStr] ?? ['orders' => 0, 'revenue' => new Number('0.00')];
            $cogsNum = $cogsByDate[$dateStr] ?? new Number('0.00');
            $revenueNum = $orderData['revenue'];

            $series[] = [
                'date' => $dateStr,
                'label' => $cursor->format('d/m'),
                'order_count' => $orderData['orders'],
                'revenue' => $revenueNum->value,
                'cogs' => $cogsNum->value,
                'gross_profit' => $revenueNum->sub($cogsNum)->round(2)->value,
            ];

            $cursor = $cursor->addDay();
        }

        return $series;
    }

    /**
     * @return list<array{
     *     date: string,
     *     label: string,
     *     order_count: int,
     *     revenue: numeric-string,
     *     cogs: numeric-string,
     *     gross_profit: numeric-string
     * }>
     */
    private function buildMonthlySeries(CarbonImmutable $end, int $months): array
    {
        $start = $end->subMonths($months - 1)->startOfMonth();

        /** @var list<object{sales_month: string, total_orders: int|string, total_revenue: string|float|int}> $revenueRows */
        $revenueRows = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$start, $end])
            ->select([
                DB::raw("TO_CHAR(created_at, 'YYYY-MM') as sales_month"),
                DB::raw('COUNT(id) as total_orders'),
                DB::raw('SUM(final_amount) as total_revenue'),
            ])
            ->groupBy(DB::raw("TO_CHAR(created_at, 'YYYY-MM')"))
            ->get()
            ->all();

        /** @var array<string, array{orders: int, revenue: Number}> $revenueByMonth */
        $revenueByMonth = [];
        foreach ($revenueRows as $row) {
            $revenueByMonth[(string) $row->sales_month] = [
                'orders' => (int) $row->total_orders,
                'revenue' => $this->decimal($row->total_revenue),
            ];
        }

        /** @var list<object{cogs_month: string, total_cogs: string|float|int}> $cogsRows */
        $cogsRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select([
                DB::raw("TO_CHAR(orders.created_at, 'YYYY-MM') as cogs_month"),
                DB::raw('SUM(order_items.unit_hpp * order_items.quantity) as total_cogs'),
            ])
            ->groupBy(DB::raw("TO_CHAR(orders.created_at, 'YYYY-MM')"))
            ->get()
            ->all();

        /** @var array<string, Number> $cogsByMonth */
        $cogsByMonth = [];
        foreach ($cogsRows as $row) {
            $cogsByMonth[(string) $row->cogs_month] = $this->decimal($row->total_cogs);
        }

        $series = [];
        $cursor = $start;
        for ($i = 0; $i < $months; $i++) {
            $monthStr = $cursor->format('Y-m');
            $orderData = $revenueByMonth[$monthStr] ?? ['orders' => 0, 'revenue' => new Number('0.00')];
            $cogsNum = $cogsByMonth[$monthStr] ?? new Number('0.00');
            $revenueNum = $orderData['revenue'];

            $series[] = [
                'date' => $monthStr,
                'label' => $cursor->format('M y'),
                'order_count' => $orderData['orders'],
                'revenue' => $revenueNum->value,
                'cogs' => $cogsNum->value,
                'gross_profit' => $revenueNum->sub($cogsNum)->round(2)->value,
            ];

            $cursor = $cursor->addMonth();
        }

        return $series;
    }

    private function decimal(mixed $value): Number
    {
        return (new Number(is_numeric($value) ? (string) $value : '0'))->round(2);
    }
}
