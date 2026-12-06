<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;

class CustomerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Customer::query()->updateOrCreate(
            ['code' => 'CST-MB-001'],
            [
                'name' => 'Ibu Rina',
                'company_name' => 'PT Maju Bersama',
                'phone_whatsapp' => '081298765432',
                'address' => 'Kawasan Industri Pulogadung Blok B No. 12, Jakarta Timur',
                'credit_limit' => '10000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
        );
    }
}
