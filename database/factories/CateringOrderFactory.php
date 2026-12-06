<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderType;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CateringOrder>
 */
class CateringOrderFactory extends Factory
{
    protected $model = CateringOrder::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'order_id' => Order::factory()->state(['order_type' => OrderType::CATERING]),
            'customer_id' => Customer::factory(),
            'event_date' => now()->addDays(3)->toDateString(),
            'delivery_time' => '11:30',
            'delivery_address' => fake()->address(),
            'total_pax' => '50.00',
            'dp_amount' => '500000.00',
            'remaining_balance' => '1500000.00',
            'due_date' => now()->addDays(14)->toDateString(),
            'production_status' => ProductionStatus::PENDING,
        ];
    }

    public function overdue(): static
    {
        return $this->state(fn (): array => [
            'due_date' => now()->subDays(3)->toDateString(),
            'remaining_balance' => '1500000.00',
        ]);
    }

    public function paid(): static
    {
        return $this->state(fn (): array => [
            'remaining_balance' => '0.00',
        ]);
    }

    public function unpaid(): static
    {
        return $this->state(fn (): array => [
            'dp_amount' => '0.00',
            'remaining_balance' => '2000000.00',
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (): array => [
            'dp_amount' => '500000.00',
            'remaining_balance' => '1500000.00',
            'due_date' => now()->addDays(14)->toDateString(),
        ]);
    }
}
