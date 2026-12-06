<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_number' => 'TRX-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'order_type' => OrderType::DINE_IN,
            'status' => OrderStatus::COMPLETED,
            'payment_status' => PaymentStatus::PAID,
            'payment_method' => PaymentMethod::CASH,
            'subtotal' => '0.00',
            'discount_amount' => '0.00',
            'final_amount' => '0.00',
            'amount_paid' => '0.00',
            'change_due' => '0.00',
            'notes' => null,
            'cashier_user_id' => User::factory()->cashier(),
        ];
    }

    public function catering(): static
    {
        return $this->state(fn (array $attributes): array => [
            'order_type' => OrderType::CATERING,
            'invoice_number' => 'INV-KTR-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'payment_method' => PaymentMethod::TRANSFER,
        ]);
    }
}
