<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Procurement;
use App\Models\ProcurementItem;
use App\Models\RawMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ProcurementItem>
 */
class ProcurementItemFactory extends Factory
{
    protected $model = ProcurementItem::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'procurement_id' => Procurement::factory(),
            'raw_material_id' => RawMaterial::factory(),
            'quantity' => '2.00',
            'unit' => 'kg',
            'unit_price' => '50000.00',
            'subtotal_price' => '100000.00',
        ];
    }
}
