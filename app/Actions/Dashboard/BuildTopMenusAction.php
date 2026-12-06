<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\OrderStatus;
use App\Models\OrderItem;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BuildTopMenusAction
{
    /**
     * Menu terlaris berdasarkan porsi terjual, lengkap dengan margin realisasi per menu.
     *
     * @return list<array{
     *     menu_id: int,
     *     menu_name: string,
     *     total_quantity: numeric-string,
     *     total_revenue: numeric-string,
     *     margin_percent: numeric-string
     * }>
     */
    public function execute(CarbonInterface $startDate, CarbonInterface $endDate, int $limit = 5): array
    {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->endOfDay();

        /** @var list<object{menu_id: int|string, menu_name: string, total_qty: string|float|int, total_rev: string|float|int, total_cogs: string|float|int}> $rows */
        $rows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select([
                'menus.id as menu_id',
                'menus.name as menu_name',
                DB::raw('SUM(order_items.quantity) as total_qty'),
                DB::raw('SUM(order_items.subtotal_price) as total_rev'),
                DB::raw('SUM(order_items.unit_hpp * order_items.quantity) as total_cogs'),
            ])
            ->groupBy(['menus.id', 'menus.name'])
            ->orderByDesc(DB::raw('SUM(order_items.quantity)'))
            ->limit($limit)
            ->get()
            ->all();

        return array_map(function (object $row): array {
            $revenue = $this->decimal($row->total_rev);
            $cogs = $this->decimal($row->total_cogs);
            $margin = $revenue->compare(new Number('0')) > 0
                ? $revenue->sub($cogs)->div($revenue, 6)->mul(new Number('100'))->round(1)->value
                : '0.0';

            return [
                'menu_id' => (int) $row->menu_id,
                'menu_name' => (string) $row->menu_name,
                'total_quantity' => $this->decimal($row->total_qty)->value,
                'total_revenue' => $revenue->value,
                'margin_percent' => $margin,
            ];
        }, $rows);
    }

    private function decimal(mixed $value): Number
    {
        return (new Number(is_numeric($value) ? (string) $value : '0'))->round(2);
    }
}
