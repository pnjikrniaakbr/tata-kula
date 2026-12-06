<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RawMaterialPriceLog>
 */
class RawMaterialPriceLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'raw_material_id' => RawMaterial::factory(),
            'old_price' => '35000.00',
            'new_price' => '38000.00',
            'source_note' => 'Pasar Induk Cibitung',
            'recorded_by_user_id' => User::factory()->kitchen(),
            'recorded_at' => now(),
        ];
    }
}
