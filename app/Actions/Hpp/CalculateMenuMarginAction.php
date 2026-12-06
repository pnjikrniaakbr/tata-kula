<?php

declare(strict_types=1);

namespace App\Actions\Hpp;

use App\Enums\MarginStatus;
use App\Models\Menu;
use BcMath\Number;
use InvalidArgumentException;

class CalculateMenuMarginAction
{
    /**
     * Hitung persentase margin laba kotor dari model Menu.
     *
     * @return numeric-string
     */
    public function marginPercentage(Menu $menu): string
    {
        return $this->calculateMargin($menu->selling_price, $menu->current_hpp);
    }

    /**
     * Hitung persentase margin laba kotor:
     * margin% = (selling_price - current_hpp) / selling_price * 100
     * Jika selling_price <= 0, kembalikan '0.00'.
     *
     * @param  numeric-string  $sellingPrice
     * @param  numeric-string  $currentHpp
     * @return numeric-string
     */
    public function calculateMargin(string $sellingPrice, string $currentHpp): string
    {
        $selling = new Number($sellingPrice);
        if ($selling->compare(new Number('0')) <= 0) {
            return '0.00';
        }

        $hpp = new Number($currentHpp);
        $profit = $selling->sub($hpp);

        return $profit
            ->div($selling, 6)
            ->mul(new Number('100'))
            ->round(2)
            ->value;
    }

    /**
     * Tentukan status kesehatan margin laba kotor (SAFE, WARNING, DANGER) dari model Menu.
     */
    public function status(Menu $menu): MarginStatus
    {
        $margin = $this->marginPercentage($menu);

        return $this->calculateStatus($margin, $menu->target_margin_percentage);
    }

    /**
     * Tentukan status kesehatan margin laba kotor berdasarkan angka margin & target.
     *
     * @param  numeric-string  $margin
     * @param  numeric-string  $target
     * @param  numeric-string|null  $dangerBelow
     */
    public function calculateStatus(string $margin, string $target, ?string $dangerBelow = null): MarginStatus
    {
        $danger = $dangerBelow ?? (string) config('tatakula.margin_danger_below', '20.00');

        if (! is_numeric($danger)) {
            throw new InvalidArgumentException('Konfigurasi tatakula.margin_danger_below harus numerik.');
        }

        return MarginStatus::fromMargin($margin, $target, $danger);
    }

    /**
     * Hitung harga jual rekomendasi berdasarkan target margin dari model Menu:
     * harga_rekomendasi = current_hpp / (1 - target_margin_percentage / 100)
     *
     * @return numeric-string
     */
    public function recommendedPrice(Menu $menu): string
    {
        return $this->calculateRecommendedPrice($menu->current_hpp, $menu->target_margin_percentage);
    }

    /**
     * Hitung harga jual rekomendasi berdasarkan HPP dan target margin dalam persen.
     *
     * @param  numeric-string  $currentHpp
     * @param  numeric-string  $targetMarginPercentage
     * @return numeric-string
     */
    public function calculateRecommendedPrice(string $currentHpp, string $targetMarginPercentage): string
    {
        $hpp = new Number($currentHpp);
        if ($hpp->compare(new Number('0')) <= 0) {
            return '0.00';
        }

        $targetPct = new Number($targetMarginPercentage);
        $divisor = (new Number('1'))->sub($targetPct->div(new Number('100'), 6));

        if ($divisor->compare(new Number('0')) <= 0) {
            return '0.00';
        }

        return $hpp->div($divisor, 6)->round(2)->value;
    }
}
