<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Hpp\SaveMenuRecipeAction;
use App\Enums\MenuCategory;
use App\Models\Menu;
use App\Models\RawMaterial;
use Illuminate\Database\Seeder;

class MenuSeeder extends Seeder
{
    /**
     * Seed the initial menus and recipes (SCHEMA §7.3).
     *
     * Bahan "Bumbu Lengkuas" tidak ada di master bahan baku (§7.2), sehingga
     * dianggap bagian dari overhead 10% dan tidak dimasukkan ke resep.
     */
    public function run(): void
    {
        $menus = [
            [
                'code' => 'MNU-AYM-LKS',
                'name' => 'Ayam Goreng Lengkuas',
                'selling_price' => '16000.00',
                'items' => [
                    'MAT-AYM-01' => '200.0000',
                    'MAT-MYK-01' => '30.0000',
                ],
            ],
            [
                'code' => 'MNU-NSI-PTH',
                'name' => 'Nasi Putih Pulen',
                'selling_price' => '5000.00',
                'items' => [
                    'MAT-BRS-01' => '150.0000',
                ],
            ],
            [
                'code' => 'MNU-TLR-BLD',
                'name' => 'Telur Balado Merah',
                'selling_price' => '7000.00',
                'items' => [
                    'MAT-TLR-01' => '1.0000',
                    'MAT-CBR-01' => '20.0000',
                    'MAT-MYK-01' => '15.0000',
                ],
            ],
        ];

        $materials = RawMaterial::query()->get()->keyBy('code');
        $save = resolve(SaveMenuRecipeAction::class);

        foreach ($menus as $data) {
            if (Menu::query()->where('code', $data['code'])->exists()) {
                continue;
            }

            $items = [];
            foreach ($data['items'] as $materialCode => $quantity) {
                $material = $materials->get($materialCode);
                if ($material === null) {
                    continue;
                }

                $items[] = ['raw_material_id' => $material->id, 'quantity_needed' => $quantity];
            }

            $save->execute([
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => MenuCategory::MAKANAN,
                'description' => null,
                'selling_price' => $data['selling_price'],
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'is_active' => true,
                'items' => $items,
            ]);
        }
    }
}
