<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\LedgerType;
use App\Models\Customer;
use App\Models\ReceivableLedger;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ReceivableLedger>
 */
class ReceivableLedgerFactory extends Factory
{
    protected $model = ReceivableLedger::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'catering_order_id' => null,
            'transaction_type' => LedgerType::DEBIT,
            'amount' => '1000000.00',
            'balance_after' => '1000000.00',
            'reference_number' => 'INV-KTR-'.now()->format('Ymd').'-0001',
            'notes' => 'Faktur pesanan katering',
            'recorded_by_user_id' => User::factory()->cashier(),
        ];
    }

    public function debit(): static
    {
        return $this->state(fn (): array => [
            'transaction_type' => LedgerType::DEBIT,
        ]);
    }

    public function credit(): static
    {
        return $this->state(fn (): array => [
            'transaction_type' => LedgerType::CREDIT,
        ]);
    }
}
