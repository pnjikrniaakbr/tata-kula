<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RecipeItem>
 */
class RecipeItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'menu_id' => Menu::factory(),
            'raw_material_id' => RawMaterial::factory(),
            'quantity_needed' => '200.0000',
            'unit' => 'gram',
            'subtotal_cost' => '0.00',
        ];
    }
}
