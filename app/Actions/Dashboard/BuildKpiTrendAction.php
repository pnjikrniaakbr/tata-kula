<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\OrderStatus;
use App\Models\Order;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

class BuildKpiTrendAction
{
    public function __construct(private readonly BuildSalesTrendSeriesAction $trendSeries) {}

    /**
     * Bandingkan omzet periode ini dengan periode sebelumnya yang sama panjang,
     * plus 7 titik sparkline omzet harian yang berakhir pada akhir periode (maksimal hari ini).
     *
     * @param  numeric-string  $currentRevenue
     * @return array{
     *     previous_revenue: numeric-string,
     *     revenue_change_percent: numeric-string|null,
     *     sparkline: list<numeric-string>
     * }
     */
    public function execute(CarbonInterface $startDate, CarbonInterface $endDate, string $currentRevenue): array
    {
        $start = CarbonImmutable::instance($startDate)->startOfDay();
        $end = CarbonImmutable::instance($endDate)->endOfDay();

        $days = (int) $start->diffInDays($end->startOfDay()) + 1;
        $previousEnd = $start->subDay()->endOfDay();
        $previousStart = $previousEnd->subDays($days - 1)->startOfDay();

        $previousRaw = Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->whereBetween('created_at', [$previousStart, $previousEnd])
            ->selectRaw('COALESCE(SUM(final_amount), 0) as total')
            ->value('total');
        $previous = (new Number(is_numeric($previousRaw) ? (string) $previousRaw : '0'))->round(2);
        $current = new Number($currentRevenue);

        $change = null;
        if ($previous->compare(new Number('0')) > 0) {
            $change = $current->sub($previous)->div($previous, 6)->mul(new Number('100'))->round(1)->value;
        }

        $sparkEnd = $end->isFuture() ? CarbonImmutable::now() : $end;
        $sparkline = array_map(
            static fn (array $row): string => $row['revenue'],
            $this->trendSeries->execute($sparkEnd, '7d'),
        );

        return [
            'previous_revenue' => $previous->value,
            'revenue_change_percent' => $change,
            'sparkline' => $sparkline,
        ];
    }
}
