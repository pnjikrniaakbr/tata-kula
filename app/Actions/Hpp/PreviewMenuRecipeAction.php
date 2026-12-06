<?php

declare(strict_types=1);

namespace App\Actions\Hpp;

use App\Enums\MarginStatus;
use App\Models\RawMaterial;
use BcMath\Number;

class PreviewMenuRecipeAction
{
    public function __construct(
        private readonly CalculateSingleMenuHppAction $calculateHpp,
        private readonly CalculateMenuMarginAction $calculateMargin,
    ) {}

    /**
     * Hitung pratinjau HPP & margin dari resep yang sedang disusun, tanpa menyimpan apa pun.
     *
     * @param  array<int, array{raw_material_id: int|string|null, quantity_needed: string}>  $items
     * @param  numeric-string  $sellingPrice
     * @param  numeric-string  $overheadPercentage
     * @param  numeric-string  $targetMarginPercentage
     * @return array{
     *     lines: array<int, array{unit_price: numeric-string, standard_unit: string, purchase_unit: string, subtotal: numeric-string}>,
     *     material_cost: numeric-string,
     *     overhead_amount: numeric-string,
     *     hpp: numeric-string,
     *     margin: numeric-string,
     *     status: MarginStatus,
     *     recommended_price: numeric-string,
     * }
     */
    public function execute(array $items, string $sellingPrice, string $overheadPercentage, string $targetMarginPercentage): array
    {
        $ids = [];
        foreach ($items as $item) {
            if ($item['raw_material_id'] !== null && $item['raw_material_id'] !== '') {
                $ids[] = (int) $item['raw_material_id'];
            }
        }

        $materials = RawMaterial::query()->whereIn('id', $ids)->get()->keyBy('id');

        $total = new Number('0.00');
        $lines = [];

        foreach ($items as $index => $item) {
            $rawId = ($item['raw_material_id'] !== null && $item['raw_material_id'] !== '') ? (int) $item['raw_material_id'] : null;
            $material = $rawId !== null ? $materials->get($rawId) : null;
            $quantity = is_numeric($item['quantity_needed']) ? (new Number($item['quantity_needed']))->round(4)->value : null;

            if ($material === null || $quantity === null) {
                continue;
            }

            $cost = $this->calculateHpp->lineCost(
                $quantity,
                $material->current_purchase_price,
                $material->conversion_factor,
                $material->name,
            );

            $total = $total->add($cost);
            $lines[$index] = [
                'unit_price' => $material->current_purchase_price,
                'standard_unit' => $material->standard_unit,
                'purchase_unit' => $material->purchase_unit,
                'subtotal' => $cost->value,
            ];
        }

        $hpp = $this->calculateHpp->applyOverhead($total, $overheadPercentage);
        $margin = $this->calculateMargin->calculateMargin($sellingPrice, $hpp->value);

        return [
            'lines' => $lines,
            'material_cost' => $total->value,
            'overhead_amount' => $hpp->sub($total)->value,
            'hpp' => $hpp->value,
            'margin' => $margin,
            'status' => $this->calculateMargin->calculateStatus($margin, $targetMarginPercentage),
            'recommended_price' => $this->calculateMargin->calculateRecommendedPrice($hpp->value, $targetMarginPercentage),
        ];
    }
}
