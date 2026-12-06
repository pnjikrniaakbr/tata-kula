<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Models\RawMaterial;
use App\Models\UnitConversion;
use BcMath\Number;
use InvalidArgumentException;

class ResolveUnitMultiplierAction
{
    /**
     * Hitung faktor pengali ke standard_unit per 1 satuan unit yang diminta.
     *
     * Contoh:
     * - standard_unit = 'gram', unit = 'gram'   -> 1.0000
     * - purchase_unit = 'kg',   unit = 'kg'     -> conversion_factor (mis. 1000.0000)
     * - unit_conversions dari 'peti' ke 'butir' -> conversion_multiplier (mis. 160.0000)
     *
     * @throws InvalidArgumentException jika satuan tidak terdaftar untuk bahan baku ini.
     */
    public function execute(RawMaterial $material, string $unit): Number
    {
        $normalizedUnit = trim(mb_strtolower($unit));
        $standardUnit = trim(mb_strtolower($material->standard_unit));
        $purchaseUnit = trim(mb_strtolower($material->purchase_unit));

        if ($normalizedUnit === $standardUnit) {
            return new Number('1.0000');
        }

        if ($normalizedUnit === $purchaseUnit) {
            return new Number($material->conversion_factor);
        }

        $conversion = $material->relationLoaded('unitConversions')
            ? $material->unitConversions->first(
                fn (UnitConversion $c): bool => trim(mb_strtolower($c->from_unit)) === $normalizedUnit
                    && trim(mb_strtolower($c->to_unit)) === $standardUnit
            )
            : $material->unitConversions()
                ->whereRaw('LOWER(from_unit) = ?', [$normalizedUnit])
                ->whereRaw('LOWER(to_unit) = ?', [$standardUnit])
                ->first();

        if ($conversion instanceof UnitConversion) {
            return new Number($conversion->conversion_multiplier);
        }

        throw new InvalidArgumentException(
            "Satuan [{$unit}] tidak dikenal untuk bahan baku [{$material->name}]."
        );
    }
}
