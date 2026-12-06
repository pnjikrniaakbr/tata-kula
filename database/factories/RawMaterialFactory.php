<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RawMaterial>
 */
class RawMaterialFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'MAT-'.strtoupper(fake()->unique()->lexify('???')).'-'.fake()->unique()->numerify('##'),
            'name' => fake()->words(3, true),
            'category' => RawMaterialCategory::LAINNYA,
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'min_stock' => '500.00',
            'current_stock' => '2500.00',
            'current_purchase_price' => '25000.00',
        ];
    }

    public function lowStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'min_stock' => '500.00',
            'current_stock' => '200.00',
        ]);
    }

    public function outOfStock(): static
    {
        return $this->state(fn (array $attributes) => [
            'current_stock' => '0.00',
        ]);
    }

    public function category(RawMaterialCategory $category): static
    {
        return $this->state(fn (array $attributes) => [
            'category' => $category,
        ]);
    }
}
