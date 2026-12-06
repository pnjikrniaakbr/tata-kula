<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Models\RawMaterial;
use BcMath\Number;

class BuildInventoryValuationAction
{
    /**
     * Nilai persediaan dapur = Σ (stok standar ÷ faktor konversi × harga per satuan beli).
     * Stok minus dihitung nol. Bahan menipis = stok ≤ min_stock.
     *
     * @return array{total_value: numeric-string, material_count: int, low_stock_count: int}
     */
    public function execute(): array
    {
        $total = RawMaterial::query()
            ->selectRaw('COALESCE(SUM(GREATEST(current_stock, 0) / NULLIF(conversion_factor, 0) * current_purchase_price), 0) as total_value')
            ->value('total_value');

        return [
            'total_value' => (new Number(is_numeric($total) ? (string) $total : '0'))->round(2)->value,
            'material_count' => RawMaterial::query()->count(),
            'low_stock_count' => RawMaterial::query()->lowStock()->count(),
        ];
    }
}
