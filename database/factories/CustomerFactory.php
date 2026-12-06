<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'CST-'.strtoupper(fake()->unique()->bothify('???-###')),
            'name' => fake()->name(),
            'company_name' => fake()->optional(0.7)->company(),
            'phone_whatsapp' => '08'.fake()->numerify('##########'),
            'address' => fake()->address(),
            'credit_limit' => '10000000.00',
            'current_balance' => '0.00',
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (): array => ['is_active' => false]);
    }
}
