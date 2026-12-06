<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use Illuminate\Database\Seeder;

class RawMaterialSeeder extends Seeder
{
    /**
     * Seed the initial kitchen raw materials (SCHEMA §7.2).
     */
    public function run(): void
    {
        $materials = [
            [
                'code' => 'MAT-AYM-01',
                'name' => 'Ayam Ras Segar',
                'category' => RawMaterialCategory::UNGGAS,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '38000.00',
                'min_stock' => '5000.00',
                'current_stock' => '20000.00',
            ],
            [
                'code' => 'MAT-BRS-01',
                'name' => 'Beras Ramos Super',
                'category' => RawMaterialCategory::SEMBAKO,
                'standard_unit' => 'gram',
                'purchase_unit' => 'karung',
                'conversion_factor' => '50000.0000',
                'current_purchase_price' => '650000.00',
                'min_stock' => '10000.00',
                'current_stock' => '100000.00',
            ],
            [
                'code' => 'MAT-MYK-01',
                'name' => 'Minyak Goreng Sawit',
                'category' => RawMaterialCategory::SEMBAKO,
                'standard_unit' => 'ml',
                'purchase_unit' => 'liter',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '17500.00',
                'min_stock' => '3000.00',
                'current_stock' => '15000.00',
            ],
            [
                'code' => 'MAT-CBR-01',
                'name' => 'Cabai Rawit Merah',
                'category' => RawMaterialCategory::BUMBU,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '55000.00',
                'min_stock' => '1000.00',
                'current_stock' => '5000.00',
            ],
            [
                'code' => 'MAT-TLR-01',
                'name' => 'Telur Ayam Negeri',
                'category' => RawMaterialCategory::UNGGAS,
                'standard_unit' => 'butir',
                'purchase_unit' => 'peti',
                'conversion_factor' => '160.0000',
                'current_purchase_price' => '280000.00',
                'min_stock' => '60.00',
                'current_stock' => '320.00',
            ],
        ];

        foreach ($materials as $material) {
            RawMaterial::query()->firstOrCreate(['code' => $material['code']], $material);
        }
    }
}
