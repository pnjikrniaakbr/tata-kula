<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\MenuCategory;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class BuildSalesDistributionAction
{
    /**
     * Distribusi penjualan per kategori menu dan per metode pembayaran dalam rentang tanggal.
     *
     * @return array{
     *     by_category: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
     *     by_payment: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>,
     *     total_category: numeric-string,
     *     total_payment: numeric-string
     * }
     */
    public function execute(CarbonInterface $startDate, CarbonInterface $endDate): array
    {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->endOfDay();

        /** @var list<object{bucket: string, total: string|float|int}> $categoryRows */
        $categoryRows = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->where('orders.status', OrderStatus::COMPLETED)
            ->whereBetween('orders.created_at', [$start, $end])
            ->select([
                'menus.category as bucket',
                DB::raw('SUM(order_items.subtotal_price) as total'),
            ])
            ->groupBy('menus.category')
            ->get()
            ->all();

        /** @var list<object{bucket: string, total: string|float|int}> $paymentRows */
        $paymentRows = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$start, $end])
            ->select([
                'payment_method as bucket',
                DB::raw('SUM(final_amount) as total'),
            ])
            ->groupBy('payment_method')
            ->get()
            ->all();

        $byCategory = $this->buildSlices($categoryRows, fn (string $key): string => MenuCategory::tryFrom($key)?->label() ?? $key);
        $byPayment = $this->buildSlices($paymentRows, fn (string $key): string => PaymentMethod::tryFrom($key)?->label() ?? $key);

        return [
            'by_category' => $byCategory['slices'],
            'by_payment' => $byPayment['slices'],
            'total_category' => $byCategory['total'],
            'total_payment' => $byPayment['total'],
        ];
    }

    /**
     * @param  list<object{bucket: string, total: string|float|int}>  $rows
     * @param  callable(string): string  $labeller
     * @return array{slices: list<array{key: string, label: string, value: numeric-string, percent: numeric-string}>, total: numeric-string}
     */
    private function buildSlices(array $rows, callable $labeller): array
    {
        $total = new Number('0.00');
        $items = [];

        foreach ($rows as $row) {
            $value = $this->decimal($row->total);
            $total = $total->add($value);
            $items[] = ['key' => (string) $row->bucket, 'value' => $value];
        }

        usort($items, fn (array $a, array $b): int => $b['value']->compare($a['value']));

        $slices = [];
        foreach ($items as $item) {
            $percent = $total->compare(new Number('0')) > 0
                ? $item['value']->div($total, 6)->mul(new Number('100'))->round(1)->value
                : '0.0';

            $slices[] = [
                'key' => $item['key'],
                'label' => $labeller($item['key']),
                'value' => $item['value']->value,
                'percent' => $percent,
            ];
        }

        return ['slices' => $slices, 'total' => $total->round(2)->value];
    }

    private function decimal(mixed $value): Number
    {
        return (new Number(is_numeric($value) ? (string) $value : '0'))->round(2);
    }
}
