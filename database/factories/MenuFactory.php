<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\MenuCategory;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Menu>
 */
class MenuFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'MNU-'.strtoupper(fake()->unique()->lexify('???')).'-'.fake()->unique()->numerify('##'),
            'name' => fake()->words(3, true),
            'category' => MenuCategory::MAKANAN,
            'description' => null,
            'selling_price' => '15000.00',
            'current_hpp' => '0.00',
            'overhead_percentage' => '10.00',
            'target_margin_percentage' => '35.00',
            'image_url' => null,
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['is_active' => false]);
    }

    public function category(MenuCategory $category): static
    {
        return $this->state(fn (array $attributes) => ['category' => $category]);
    }
}
