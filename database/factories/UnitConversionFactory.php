<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RawMaterial;
use App\Models\UnitConversion;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UnitConversion>
 */
class UnitConversionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'raw_material_id' => RawMaterial::factory(),
            'from_unit' => 'peti',
            'to_unit' => 'butir',
            'conversion_multiplier' => '160.0000',
        ];
    }
}
