<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Procurement;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;

class BuildCashFlowSeriesAction
{
    /**
     * Arus kas harian: pemasukan (penjualan POS + pelunasan/DP kasbon) versus belanja dapur.
     * Hari tanpa transaksi bernilai 0.00.
     *
     * @return list<array{date: string, label: string, income: numeric-string, expense: numeric-string}>
     */
    public function execute(?CarbonInterface $endDate = null, int $days = 7): array
    {
        $end = CarbonImmutable::instance($endDate ?? now())->endOfDay();
        $start = $end->subDays($days - 1)->startOfDay();

        $posIncome = $this->sumByDate(
            Order::query()
                ->where('status', OrderStatus::COMPLETED)
                ->where('order_type', '!=', OrderType::CATERING)
                ->whereBetween('created_at', [$start, $end]),
            'created_at',
            'final_amount',
        );

        $kasbonIncome = $this->sumByDate(
            Payment::query()->whereBetween('payment_date', [$start, $end]),
            'payment_date',
            'amount',
        );

        $expense = $this->sumByDate(
            Procurement::query()->whereBetween('purchase_date', [$start->toDateString(), $end->toDateString()]),
            'purchase_date',
            'total_amount',
        );

        $series = [];
        $cursor = $start;
        for ($i = 0; $i < $days; $i++) {
            $key = $cursor->toDateString();
            $zero = new Number('0.00');
            $income = ($posIncome[$key] ?? $zero)->add($kasbonIncome[$key] ?? $zero);

            $series[] = [
                'date' => $key,
                'label' => $cursor->format('d/m'),
                'income' => $income->round(2)->value,
                'expense' => ($expense[$key] ?? $zero)->round(2)->value,
            ];

            $cursor = $cursor->addDay();
        }

        return $series;
    }

    /**
     * @param  Builder<*>  $query
     * @param  literal-string  $dateColumn
     * @param  literal-string  $amountColumn
     * @return array<string, Number>
     */
    private function sumByDate(Builder $query, string $dateColumn, string $amountColumn): array
    {
        /** @var list<object{bucket_date: string, total: string|float|int}> $rows */
        $rows = $query
            ->selectRaw("DATE({$dateColumn}) as bucket_date, SUM({$amountColumn}) as total")
            ->groupByRaw("DATE({$dateColumn})")
            ->get()
            ->all();

        $result = [];
        foreach ($rows as $row) {
            $result[(string) $row->bucket_date] = (new Number(is_numeric($row->total) ? (string) $row->total : '0'))->round(2);
        }

        return $result;
    }
}
