<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'receivable_ledger_id' => null,
            'customer_id' => Customer::factory(),
            'amount' => '500000.00',
            'payment_method' => PaymentMethod::TRANSFER,
            'proof_image_url' => 'https://res.cloudinary.com/demo/image/upload/sample.jpg',
            'payment_date' => now(),
            'notes' => 'Pembayaran angsuran piutang',
            'recorded_by_user_id' => User::factory()->cashier(),
        ];
    }
}
