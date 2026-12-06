<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use BcMath\Number;

class BuildPriceTrendAction
{
    /**
     * Susun tren harga beli: entri terbaru di atas dengan selisih persen
     * per perubahan, plus ringkasan dari harga pertama sampai terakhir.
     *
     * @return array{
     *     entries: list<array{log: RawMaterialPriceLog, change_percent: numeric-string|null, direction: 'up'|'down'|'flat'}>,
     *     summary: array{first_price: numeric-string, latest_price: numeric-string, lowest_price: numeric-string, highest_price: numeric-string, overall_change_percent: numeric-string|null, overall_direction: 'up'|'down'|'flat'}|null
     * }
     */
    public function execute(RawMaterial $material): array
    {
        $logs = RawMaterialPriceLog::query()
            ->with('recordedBy')
            ->where('raw_material_id', $material->id)
            ->orderByDesc('recorded_at')
            ->orderByDesc('id')
            ->get();

        if ($logs->isEmpty()) {
            return ['entries' => [], 'summary' => null];
        }

        $entries = [];
        $lowest = null;
        $highest = null;

        foreach ($logs as $log) {
            $entries[] = [
                'log' => $log,
                'change_percent' => $this->changePercent($log->old_price, $log->new_price),
                'direction' => $this->direction($log->old_price, $log->new_price),
            ];

            foreach ([$log->old_price, $log->new_price] as $price) {
                $number = new Number($price);
                if ($lowest === null || $number->compare($lowest) < 0) {
                    $lowest = $number;
                }
                if ($highest === null || $number->compare($highest) > 0) {
                    $highest = $number;
                }
            }
        }

        $first = $logs->last()->old_price;
        $latest = $logs->first()->new_price;

        return [
            'entries' => $entries,
            'summary' => [
                'first_price' => (new Number($first))->round(2)->value,
                'latest_price' => (new Number($latest))->round(2)->value,
                'lowest_price' => $lowest->round(2)->value,
                'highest_price' => $highest->round(2)->value,
                'overall_change_percent' => $this->changePercent($first, $latest),
                'overall_direction' => $this->direction($first, $latest),
            ],
        ];
    }

    /**
     * @param  numeric-string  $old
     * @param  numeric-string  $new
     * @return numeric-string|null
     */
    private function changePercent(string $old, string $new): ?string
    {
        $oldNumber = new Number($old);

        if ($oldNumber->compare(new Number('0')) === 0) {
            return null;
        }

        return (new Number($new))
            ->sub($oldNumber)
            ->mul(new Number('100'))
            ->div($oldNumber, 6)
            ->round(2)
            ->value;
    }

    /**
     * @param  numeric-string  $old
     * @param  numeric-string  $new
     * @return 'up'|'down'|'flat'
     */
    private function direction(string $old, string $new): string
    {
        return match ((new Number($new))->compare(new Number($old))) {
            1 => 'up',
            -1 => 'down',
            default => 'flat',
        };
    }
}
