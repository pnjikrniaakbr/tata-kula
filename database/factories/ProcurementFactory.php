<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Procurement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Procurement>
 */
class ProcurementFactory extends Factory
{
    protected $model = Procurement::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'invoice_code' => 'PRC-'.now()->format('Ymd').'-'.fake()->unique()->numerify('####'),
            'supplier_name' => fake()->company(),
            'purchase_date' => now()->toDateString(),
            'total_amount' => '100000.00',
            'receipt_image_url' => 'https://res.cloudinary.com/demo/image/upload/sample-receipt.jpg',
            'notes' => fake()->sentence(),
            'recorded_by_user_id' => User::factory()->kitchen(),
        ];
    }
}
