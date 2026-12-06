<?php

declare(strict_types=1);

namespace App\Actions\Hpp;

use App\Models\Menu;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CalculateSingleMenuHppAction
{
    /**
     * Hitung total HPP per porsi menu dan perbarui subtotal_cost item resep serta current_hpp menu.
     *
     * Formula PRD §7.1:
     * biaya_bahan = Σ (quantity_needed / conversion_factor × current_purchase_price)
     * HPP = biaya_bahan × (1 + overhead_percentage / 100)
     *
     * @return numeric-string HPP akhir dalam format desimal 2 angka di belakang koma.
     *
     * @throws InvalidArgumentException jika faktor konversi bahan <= 0.
     */
    public function execute(Menu $menu): string
    {
        return DB::transaction(function () use ($menu): string {
            $menu->loadMissing('recipeItems.rawMaterial');

            $totalMaterialCost = new Number('0.00');

            foreach ($menu->recipeItems as $item) {
                $material = $item->rawMaterial;

                $itemCost = $this->lineCost(
                    $item->quantity_needed,
                    $material->current_purchase_price,
                    $material->conversion_factor,
                    $material->name,
                );

                if ($item->subtotal_cost !== $itemCost->value) {
                    $item->update(['subtotal_cost' => $itemCost->value]);
                }

                $totalMaterialCost = $totalMaterialCost->add($itemCost);
            }

            $hpp = $this->applyOverhead($totalMaterialCost, $menu->overhead_percentage);

            if ($menu->current_hpp !== $hpp->value) {
                $menu->update(['current_hpp' => $hpp->value]);
            }

            return $hpp->value;
        });
    }

    /**
     * Biaya satu baris resep: (quantity × harga beli) / faktor konversi, dibulatkan 2 desimal.
     * Dikali dulu baru dibagi agar presisi tidak hilang pada pembagi besar.
     *
     * @param  numeric-string  $quantity  Takaran dalam standard_unit.
     * @param  numeric-string  $purchasePrice  Harga beli per purchase_unit.
     * @param  numeric-string  $conversionFactor  Jumlah standard_unit per purchase_unit.
     *
     * @throws InvalidArgumentException jika faktor konversi <= 0.
     */
    public function lineCost(string $quantity, string $purchasePrice, string $conversionFactor, string $materialName = ''): Number
    {
        $factor = new Number($conversionFactor);

        if ($factor->compare(new Number('0')) <= 0) {
            throw new InvalidArgumentException(
                "Faktor konversi bahan [{$materialName}] harus bernilai positif."
            );
        }

        return (new Number($quantity))
            ->mul(new Number($purchasePrice))
            ->div($factor, 8)
            ->round(2);
    }

    /**
     * HPP = biaya_bahan × (1 + overhead_percentage / 100), dibulatkan 2 desimal.
     *
     * @param  numeric-string  $overheadPercentage
     */
    public function applyOverhead(Number $materialCost, string $overheadPercentage): Number
    {
        $multiplier = (new Number('1'))->add((new Number($overheadPercentage))->div(new Number('100'), 6));

        return $materialCost->mul($multiplier)->round(2);
    }
}
