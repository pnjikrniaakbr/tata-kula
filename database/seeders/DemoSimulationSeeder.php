<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Actions\Hpp\CalculateSingleMenuHppAction;
use App\Enums\LedgerType;
use App\Enums\MarginStatus;
use App\Enums\MenuCategory;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductionStatus;
use App\Enums\RawMaterialCategory;
use App\Enums\UserRole;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Procurement;
use App\Models\RawMaterial;
use App\Models\ReceivableLedger;
use App\Models\RecipeItem;
use App\Models\UnitConversion;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSimulationSeeder extends Seeder
{
    /**
     * Jalankan seeder simulasi dummy data realistis dan idempotent untuk TataKula.
     */
    public function run(): void
    {
        $this->command?->info('Memulai seeding data simulasi TataKula (Warung Nasi & Katering Elan Putra)...');

        $users = $this->seedStaff();
        $materials = $this->seedRawMaterials();
        $menus = $this->seedMenusAndRecipes($materials);
        $customers = $this->seedCustomers();
        $this->seedProcurements($users['kitchen'], $materials);
        $this->seedPosOrders($users['cashier'], $menus);
        $this->seedCateringOrdersAndLedgers($users['cashier'], $menus, $customers);

        $this->printSummary();
    }

    /**
     * 1. Manajemen Staf: Jangan duplikasi akun existing.
     *
     * @return array{owner: User, cashier: User, kitchen: User}
     */
    private function seedStaff(): array
    {
        $owner = User::query()->where('role', UserRole::OWNER)->first()
            ?? User::query()->updateOrCreate(
                ['email' => 'owner@elanputra.com'],
                [
                    'name' => 'Pemilik Elan Putra',
                    'password' => 'password',
                    'role' => UserRole::OWNER,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

        $cashier = User::query()->where('role', UserRole::CASHIER)->first()
            ?? User::query()->updateOrCreate(
                ['email' => 'kasir@elanputra.com'],
                [
                    'name' => 'Kasir Elan Putra',
                    'password' => 'password',
                    'role' => UserRole::CASHIER,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

        $kitchen = User::query()->where('role', UserRole::KITCHEN)->first()
            ?? User::query()->updateOrCreate(
                ['email' => 'kitchen@elanputra.com'],
                [
                    'name' => 'Dapur Elan Putra',
                    'password' => 'password',
                    'role' => UserRole::KITCHEN,
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

        return [
            'owner' => $owner,
            'cashier' => $cashier,
            'kitchen' => $kitchen,
        ];
    }

    /**
     * 2. Bahan Baku: 14 varian bahan dapur dengan minimal 2 bahan berada di bawah batas stok minimum.
     *
     * @return array<string, RawMaterial>
     */
    private function seedRawMaterials(): array
    {
        $definitions = [
            [
                'code' => 'MAT-BRS-01',
                'name' => 'Beras Ramos Super',
                'category' => RawMaterialCategory::SEMBAKO,
                'standard_unit' => 'gram',
                'purchase_unit' => 'karung',
                'conversion_factor' => '50000.0000',
                'current_purchase_price' => '650000.00',
                'min_stock' => '10000.00',
                'current_stock' => '85000.00',
            ],
            [
                'code' => 'MAT-AYM-01',
                'name' => 'Ayam Ras Segar',
                'category' => RawMaterialCategory::UNGGAS,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '38000.00',
                'min_stock' => '5000.00',
                'current_stock' => '16000.00',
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
                'current_stock' => '240.00',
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
                'current_stock' => '14000.00',
            ],
            [
                // Peringatan stok menipis #1: 800 <= 1000
                'code' => 'MAT-CBM-01',
                'name' => 'Cabai Merah Keriting',
                'category' => RawMaterialCategory::BUMBU,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '45000.00',
                'min_stock' => '1000.00',
                'current_stock' => '800.00',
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
                'current_stock' => '3500.00',
            ],
            [
                'code' => 'MAT-BWM-01',
                'name' => 'Bawang Merah Brebes',
                'category' => RawMaterialCategory::BUMBU,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '35000.00',
                'min_stock' => '2000.00',
                'current_stock' => '6500.00',
            ],
            [
                // Peringatan stok menipis #2: 1200 <= 1500
                'code' => 'MAT-BWP-01',
                'name' => 'Bawang Putih Honan',
                'category' => RawMaterialCategory::BUMBU,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '40000.00',
                'min_stock' => '1500.00',
                'current_stock' => '1200.00',
            ],
            [
                'code' => 'MAT-LLE-01',
                'name' => 'Ikan Lele Segar',
                'category' => RawMaterialCategory::LAINNYA,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '26000.00',
                'min_stock' => '3000.00',
                'current_stock' => '9500.00',
            ],
            [
                'code' => 'MAT-THU-01',
                'name' => 'Tahu Putih Dapur',
                'category' => RawMaterialCategory::LAINNYA,
                'standard_unit' => 'potong',
                'purchase_unit' => 'papan',
                'conversion_factor' => '50.0000',
                'current_purchase_price' => '35000.00',
                'min_stock' => '20.00',
                'current_stock' => '75.00',
            ],
            [
                'code' => 'MAT-TMP-01',
                'name' => 'Tempe Daun Tradisional',
                'category' => RawMaterialCategory::LAINNYA,
                'standard_unit' => 'potong',
                'purchase_unit' => 'lonjor',
                'conversion_factor' => '15.0000',
                'current_purchase_price' => '12000.00',
                'min_stock' => '15.00',
                'current_stock' => '40.00',
            ],
            [
                'code' => 'MAT-KCP-01',
                'name' => 'Kecap Manis Mantap',
                'category' => RawMaterialCategory::BUMBU,
                'standard_unit' => 'ml',
                'purchase_unit' => 'botol',
                'conversion_factor' => '600.0000',
                'current_purchase_price' => '22000.00',
                'min_stock' => '500.00',
                'current_stock' => '2200.00',
            ],
            [
                'code' => 'MAT-GLA-01',
                'name' => 'Gula Pasir Kristal',
                'category' => RawMaterialCategory::SEMBAKO,
                'standard_unit' => 'gram',
                'purchase_unit' => 'kg',
                'conversion_factor' => '1000.0000',
                'current_purchase_price' => '18000.00',
                'min_stock' => '1000.00',
                'current_stock' => '4500.00',
            ],
            [
                'code' => 'MAT-BOX-01',
                'name' => 'Dus Nasi Box Katering 20x20',
                'category' => RawMaterialCategory::KEMASAN,
                'standard_unit' => 'pcs',
                'purchase_unit' => 'pack',
                'conversion_factor' => '100.0000',
                'current_purchase_price' => '85000.00',
                'min_stock' => '50.00',
                'current_stock' => '280.00',
            ],
        ];

        $models = [];
        foreach ($definitions as $data) {
            /** @var RawMaterial $material */
            $material = RawMaterial::query()->updateOrCreate(['code' => $data['code']], $data);
            $models[$data['code']] = $material;

            if ($material->standard_unit !== $material->purchase_unit) {
                UnitConversion::query()->firstOrCreate(
                    [
                        'raw_material_id' => $material->id,
                        'from_unit' => $material->purchase_unit,
                        'to_unit' => $material->standard_unit,
                    ],
                    [
                        'conversion_multiplier' => $material->conversion_factor,
                    ]
                );
            }
        }

        return $models;
    }

    /**
     * 3. Katalog Menu & Resep (11 menu + komposisi resep):
     *    8 menu harian warung, 3 paket box katering.
     *    Margin: mayoritas Sehat, 1 Waspada (MNU-AYM-BKR: ~24.19%), 1 Bahaya (KTR-BOX-SLT: ~14.44%).
     *
     * @param  array<string, RawMaterial>  $materials
     * @return array<string, Menu>
     */
    private function seedMenusAndRecipes(array $materials): array
    {
        $definitions = [
            // 8 Menu Harian Warung
            [
                'code' => 'MNU-AYM-LKS',
                'name' => 'Ayam Goreng Lengkuas',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Ayam goreng berbumbu lengkuas gurih renyah khas Elan Putra.',
                'selling_price' => '16000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-AYM-01' => ['qty' => '200.0000', 'unit' => 'gram'],
                    'MAT-MYK-01' => ['qty' => '30.0000', 'unit' => 'ml'],
                ],
            ],
            [
                'code' => 'MNU-NSI-PTH',
                'name' => 'Nasi Putih Pulen',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Nasi putih pulen hangat dari beras Ramos pilihan.',
                'selling_price' => '5000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-BRS-01' => ['qty' => '150.0000', 'unit' => 'gram'],
                ],
            ],
            [
                'code' => 'MNU-TLR-BLD',
                'name' => 'Telur Balado Merah',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Telur rebus goreng dengan sambal balado merah pedas manis.',
                'selling_price' => '7000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-TLR-01' => ['qty' => '1.0000', 'unit' => 'butir'],
                    'MAT-CBM-01' => ['qty' => '20.0000', 'unit' => 'gram'],
                    'MAT-CBR-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-BWM-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-MYK-01' => ['qty' => '15.0000', 'unit' => 'ml'],
                ],
            ],
            [
                'code' => 'MNU-LLE-GRP',
                'name' => 'Lele Goreng Crispy',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Ikan lele segar goreng renyah bumbu ketumbar bawang.',
                'selling_price' => '13000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-LLE-01' => ['qty' => '180.0000', 'unit' => 'gram'],
                    'MAT-MYK-01' => ['qty' => '35.0000', 'unit' => 'ml'],
                    'MAT-BWP-01' => ['qty' => '5.0000', 'unit' => 'gram'],
                ],
            ],
            [
                'code' => 'MNU-THU-TMP',
                'name' => 'Tahu & Tempe Bacem',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Sepasang tahu dan tempe bacem bumbu rempah gula jawa legit.',
                'selling_price' => '5000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-THU-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-TMP-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-KCP-01' => ['qty' => '20.0000', 'unit' => 'ml'],
                    'MAT-GLA-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-BWM-01' => ['qty' => '5.0000', 'unit' => 'gram'],
                ],
            ],
            [
                'code' => 'MNU-SBL-TRC',
                'name' => 'Sambal Terasi Dadak',
                'category' => MenuCategory::PELENGKAP,
                'description' => 'Sambal terasi segar diulek dadak pedas nampol.',
                'selling_price' => '4000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-CBR-01' => ['qty' => '15.0000', 'unit' => 'gram'],
                    'MAT-CBM-01' => ['qty' => '15.0000', 'unit' => 'gram'],
                    'MAT-BWM-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-GLA-01' => ['qty' => '5.0000', 'unit' => 'gram'],
                ],
            ],
            [
                'code' => 'MNU-EST-MNJ',
                'name' => 'Es Teh Manis Jumbo',
                'category' => MenuCategory::MINUMAN,
                'description' => 'Es teh seduh daun melati gelas jumbo menyegarkan.',
                'selling_price' => '4000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-GLA-01' => ['qty' => '25.0000', 'unit' => 'gram'],
                ],
            ],
            [
                // MENU WASPADA: HPP ~12.888,34 vs Jual 17.000 -> Margin ~24.19% (antara 20% s/d 35%)
                'code' => 'MNU-AYM-BKR',
                'name' => 'Ayam Bakar Madu Spesial',
                'category' => MenuCategory::MAKANAN,
                'description' => 'Ayam bakar oles kecap madu rempah karamelisasi gurih.',
                'selling_price' => '17000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-AYM-01' => ['qty' => '250.0000', 'unit' => 'gram'],
                    'MAT-MYK-01' => ['qty' => '20.0000', 'unit' => 'ml'],
                    'MAT-KCP-01' => ['qty' => '40.0000', 'unit' => 'ml'],
                    'MAT-BWP-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                ],
            ],

            // 3 Paket Nasi Box Katering
            [
                'code' => 'KTR-BOX-LKS',
                'name' => 'Nasi Box Berkah Ayam Lengkuas',
                'category' => MenuCategory::PAKET_KATERING,
                'description' => 'Paket lengkap: Nasi putih pulen, ayam lengkuas, tahu tempe bacem, sambal & kerupuk dalam dus tebal.',
                'selling_price' => '26000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-BRS-01' => ['qty' => '150.0000', 'unit' => 'gram'],
                    'MAT-AYM-01' => ['qty' => '200.0000', 'unit' => 'gram'],
                    'MAT-THU-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-TMP-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-MYK-01' => ['qty' => '40.0000', 'unit' => 'ml'],
                    'MAT-CBM-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-BOX-01' => ['qty' => '1.0000', 'unit' => 'pcs'],
                ],
            ],
            [
                'code' => 'KTR-BOX-LLE',
                'name' => 'Nasi Box Syukuran Lele Komplit',
                'category' => MenuCategory::PAKET_KATERING,
                'description' => 'Paket hemat syukuran: Nasi putih, lele crispy, telur balado, sambal & lalapan.',
                'selling_price' => '22000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-BRS-01' => ['qty' => '150.0000', 'unit' => 'gram'],
                    'MAT-LLE-01' => ['qty' => '180.0000', 'unit' => 'gram'],
                    'MAT-TLR-01' => ['qty' => '1.0000', 'unit' => 'butir'],
                    'MAT-MYK-01' => ['qty' => '40.0000', 'unit' => 'ml'],
                    'MAT-CBR-01' => ['qty' => '10.0000', 'unit' => 'gram'],
                    'MAT-BOX-01' => ['qty' => '1.0000', 'unit' => 'pcs'],
                ],
            ],
            [
                // MENU BAHAYA: HPP ~20.533,34 vs Jual 24.000 -> Margin ~14.44% (< 20%)
                'code' => 'KTR-BOX-SLT',
                'name' => 'Nasi Box Sultan Dobel Lauk',
                'category' => MenuCategory::PAKET_KATERING,
                'description' => 'Paket VIP: Porsi nasi ekstra, dobel lauk ayam bakar + telur balado, tahu tempe & sambal mantap.',
                'selling_price' => '24000.00',
                'overhead_percentage' => '10.00',
                'target_margin_percentage' => '35.00',
                'items' => [
                    'MAT-BRS-01' => ['qty' => '200.0000', 'unit' => 'gram'],
                    'MAT-AYM-01' => ['qty' => '250.0000', 'unit' => 'gram'],
                    'MAT-TLR-01' => ['qty' => '1.0000', 'unit' => 'butir'],
                    'MAT-THU-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-TMP-01' => ['qty' => '1.0000', 'unit' => 'potong'],
                    'MAT-MYK-01' => ['qty' => '50.0000', 'unit' => 'ml'],
                    'MAT-KCP-01' => ['qty' => '25.0000', 'unit' => 'ml'],
                    'MAT-CBM-01' => ['qty' => '15.0000', 'unit' => 'gram'],
                    'MAT-BOX-01' => ['qty' => '1.0000', 'unit' => 'pcs'],
                ],
            ],
        ];

        $calculateHpp = resolve(CalculateSingleMenuHppAction::class);
        $menus = [];

        foreach ($definitions as $data) {
            /** @var Menu $menu */
            $menu = Menu::query()->updateOrCreate(
                ['code' => $data['code']],
                [
                    'name' => $data['name'],
                    'category' => $data['category'],
                    'description' => $data['description'],
                    'selling_price' => $data['selling_price'],
                    'overhead_percentage' => $data['overhead_percentage'],
                    'target_margin_percentage' => $data['target_margin_percentage'],
                    'is_active' => true,
                ]
            );

            // Simpan / sinkronisasi item resep
            foreach ($data['items'] as $matCode => $itemInfo) {
                $material = $materials[$matCode] ?? null;
                if ($material === null) {
                    continue;
                }

                RecipeItem::query()->updateOrCreate(
                    [
                        'menu_id' => $menu->id,
                        'raw_material_id' => $material->id,
                    ],
                    [
                        'quantity_needed' => $itemInfo['qty'],
                        'unit' => $itemInfo['unit'],
                        'subtotal_cost' => '0.00',
                    ]
                );
            }

            // Hitung dan simpan HPP otomatis
            $calculateHpp->execute($menu);
            $menu->refresh();
            $menus[$data['code']] = $menu;
        }

        return $menus;
    }

    /**
     * 4. Pelanggan Debitur Kasbon: 5 pelanggan dengan profil realistis.
     *
     * @return array<string, Customer>
     */
    private function seedCustomers(): array
    {
        $definitions = [
            [
                'code' => 'CST-MB-001',
                'name' => 'Ibu Rina',
                'company_name' => 'PT Maju Bersama',
                'phone_whatsapp' => '081298765432',
                'address' => 'Kawasan Industri Pulogadung Blok B No. 12, Jakarta Timur',
                'credit_limit' => '10000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
            [
                'code' => 'CST-MS-002',
                'name' => 'Pak Bambang',
                'company_name' => 'PT Mega Solusi',
                'phone_whatsapp' => '081311223344',
                'address' => 'Rukan Grand Panglima Polim No. 8B, Jakarta Selatan',
                'credit_limit' => '8000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
            [
                'code' => 'CST-KD-003',
                'name' => 'Pak Hendra',
                'company_name' => 'CV Kreatif Digital',
                'phone_whatsapp' => '081577889900',
                'address' => 'The Hive Coworking Lt. 2, Cawang, Jakarta Timur',
                'credit_limit' => '5000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
            [
                'code' => 'CST-MT-004',
                'name' => 'Ibu Hj. Nurhasanah',
                'company_name' => 'Majelis Taklim Al-Ikhlas',
                'phone_whatsapp' => '081844556677',
                'address' => 'Komplek Pertamina Cempaka Putih No. 17, Jakarta Pusat',
                'credit_limit' => '4000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
            [
                'code' => 'CST-RD-005',
                'name' => 'Ibu Ratna Dewi',
                'company_name' => 'Keluarga Besar Bani Sastrowardoyo',
                'phone_whatsapp' => '081733445566',
                'address' => 'Jl. Cempaka Putih Tengah XX No. 14, Jakarta Pusat',
                'credit_limit' => '3000000.00',
                'current_balance' => '0.00',
                'is_active' => true,
            ],
        ];

        $models = [];
        foreach ($definitions as $data) {
            /** @var Customer $customer */
            $customer = Customer::query()->updateOrCreate(['code' => $data['code']], $data);
            $models[$data['code']] = $customer;
        }

        return $models;
    }

    /**
     * 5. Pengadaan Belanja: 8 transaksi belanja pasar dalam 30 hari terakhir (termasuk 1 hari ini).
     *
     * @param  array<string, RawMaterial>  $materials
     */
    private function seedProcurements(User $kitchen, array $materials): void
    {
        $procurements = [
            [
                'code' => 'PRC-SIM-01',
                'supplier' => 'Pasar Induk Kramat Jati',
                'date' => now()->subDays(27)->toDateString(),
                'notes' => 'Belanja mingguan beras dan ayam potong segar',
                'items' => [
                    ['mat' => 'MAT-BRS-01', 'qty' => '1.00', 'unit' => 'karung', 'price' => '650000.00'],
                    ['mat' => 'MAT-AYM-01', 'qty' => '25.00', 'unit' => 'kg', 'price' => '38000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-02',
                'supplier' => 'Agen Sembako Berkah Subur',
                'date' => now()->subDays(22)->toDateString(),
                'notes' => 'Pasokan minyak goreng sawit dan telur ayam',
                'items' => [
                    ['mat' => 'MAT-MYK-01', 'qty' => '20.00', 'unit' => 'liter', 'price' => '17500.00'],
                    ['mat' => 'MAT-TLR-01', 'qty' => '2.00', 'unit' => 'peti', 'price' => '280000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-03',
                'supplier' => 'Toko Sayur & Bumbu Segar Barokah',
                'date' => now()->subDays(18)->toDateString(),
                'notes' => 'Belanja cabai rawit dan bawang dapur',
                'items' => [
                    ['mat' => 'MAT-CBR-01', 'qty' => '5.00', 'unit' => 'kg', 'price' => '55000.00'],
                    ['mat' => 'MAT-BWM-01', 'qty' => '6.00', 'unit' => 'kg', 'price' => '35000.00'],
                    ['mat' => 'MAT-BWP-01', 'qty' => '4.00', 'unit' => 'kg', 'price' => '40000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-04',
                'supplier' => 'Distributor Unggas Mandiri',
                'date' => now()->subDays(13)->toDateString(),
                'notes' => 'Stok ayam potong untuk pesanan katering',
                'items' => [
                    ['mat' => 'MAT-AYM-01', 'qty' => '35.00', 'unit' => 'kg', 'price' => '38000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-05',
                'supplier' => 'Toko Plastik & Kemasan Cahaya',
                'date' => now()->subDays(9)->toDateString(),
                'notes' => 'Pengadaan dus box kemasan katering',
                'items' => [
                    ['mat' => 'MAT-BOX-01', 'qty' => '5.00', 'unit' => 'pack', 'price' => '85000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-06',
                'supplier' => 'Pasar Induk Kramat Jati',
                'date' => now()->subDays(5)->toDateString(),
                'notes' => 'Belanja lele segar, tahu putih, dan tempe daun',
                'items' => [
                    ['mat' => 'MAT-LLE-01', 'qty' => '20.00', 'unit' => 'kg', 'price' => '26000.00'],
                    ['mat' => 'MAT-THU-01', 'qty' => '6.00', 'unit' => 'papan', 'price' => '35000.00'],
                    ['mat' => 'MAT-TMP-01', 'qty' => '15.00', 'unit' => 'lonjor', 'price' => '12000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-07',
                'supplier' => 'Agen Sembako Berkah Subur',
                'date' => now()->subDays(2)->toDateString(),
                'notes' => 'Belanja beras dan minyak goreng jelang akhir pekan',
                'items' => [
                    ['mat' => 'MAT-BRS-01', 'qty' => '1.00', 'unit' => 'karung', 'price' => '650000.00'],
                    ['mat' => 'MAT-MYK-01', 'qty' => '15.00', 'unit' => 'liter', 'price' => '17500.00'],
                    ['mat' => 'MAT-GLA-01', 'qty' => '5.00', 'unit' => 'kg', 'price' => '18000.00'],
                ],
            ],
            [
                'code' => 'PRC-SIM-08',
                'supplier' => 'Toko Sayur & Bumbu Segar Barokah',
                'date' => now()->toDateString(), // Hari Ini!
                'notes' => 'Belanja bumbu segar pagi ini',
                'items' => [
                    ['mat' => 'MAT-CBM-01', 'qty' => '4.00', 'unit' => 'kg', 'price' => '45000.00'],
                    ['mat' => 'MAT-CBR-01', 'qty' => '3.00', 'unit' => 'kg', 'price' => '55000.00'],
                    ['mat' => 'MAT-BWM-01', 'qty' => '4.00', 'unit' => 'kg', 'price' => '35000.00'],
                ],
            ],
        ];

        foreach ($procurements as $procData) {
            $totalAmount = 0.00;
            $itemsPayload = [];

            foreach ($procData['items'] as $item) {
                $material = $materials[$item['mat']] ?? null;
                if ($material === null) {
                    continue;
                }

                $subtotal = (float) $item['qty'] * (float) $item['price'];
                $totalAmount += $subtotal;
                $itemsPayload[] = [
                    'raw_material_id' => $material->id,
                    'quantity' => $item['qty'],
                    'unit' => $item['unit'],
                    'unit_price' => $item['price'],
                    'subtotal_price' => number_format($subtotal, 2, '.', ''),
                ];
            }

            /** @var Procurement $procurement */
            $procurement = Procurement::query()->updateOrCreate(
                ['invoice_code' => $procData['code']],
                [
                    'supplier_name' => $procData['supplier'],
                    'purchase_date' => $procData['date'],
                    'total_amount' => number_format($totalAmount, 2, '.', ''),
                    'receipt_image_url' => null,
                    'notes' => $procData['notes'],
                    'recorded_by_user_id' => $kitchen->id,
                ]
            );

            // Re-seed item pengadaan
            $procurement->items()->delete();
            foreach ($itemsPayload as $itemData) {
                $procurement->items()->create($itemData);
            }
        }
    }

    /**
     * 6. POS Kasir / Penjualan: Minimal 45 transaksi dalam 30 hari terakhir.
     *    35 transaksi tersebar selama 29 hari ke belakang, 10 transaksi khusus hari ini (now()).
     *
     * @param  array<string, Menu>  $menus
     */
    private function seedPosOrders(User $cashier, array $menus): void
    {
        $combos = [
            // Paket 1: Ayam Lengkuas + Nasi + Es Teh
            [
                ['code' => 'MNU-AYM-LKS', 'qty' => 1],
                ['code' => 'MNU-NSI-PTH', 'qty' => 1],
                ['code' => 'MNU-EST-MNJ', 'qty' => 1],
            ],
            // Paket 2: Telur Balado + Tahu Tempe + Nasi + Sambal
            [
                ['code' => 'MNU-TLR-BLD', 'qty' => 1],
                ['code' => 'MNU-THU-TMP', 'qty' => 1],
                ['code' => 'MNU-NSI-PTH', 'qty' => 1],
                ['code' => 'MNU-SBL-TRC', 'qty' => 1],
            ],
            // Paket 3: Lele Goreng Crispy + Nasi + Sambal + Es Teh
            [
                ['code' => 'MNU-LLE-GRP', 'qty' => 1],
                ['code' => 'MNU-NSI-PTH', 'qty' => 1],
                ['code' => 'MNU-SBL-TRC', 'qty' => 1],
                ['code' => 'MNU-EST-MNJ', 'qty' => 1],
            ],
            // Paket 4: Ayam Bakar Madu + Nasi + Es Teh (Porsi Berdua)
            [
                ['code' => 'MNU-AYM-BKR', 'qty' => 2],
                ['code' => 'MNU-NSI-PTH', 'qty' => 2],
                ['code' => 'MNU-EST-MNJ', 'qty' => 2],
            ],
            // Paket 5: Ayam Lengkuas Rame-rame (Keluarga)
            [
                ['code' => 'MNU-AYM-LKS', 'qty' => 3],
                ['code' => 'MNU-THU-TMP', 'qty' => 2],
                ['code' => 'MNU-NSI-PTH', 'qty' => 3],
                ['code' => 'MNU-EST-MNJ', 'qty' => 3],
            ],
            // Paket 6: Hemat Telur + Nasi
            [
                ['code' => 'MNU-TLR-BLD', 'qty' => 1],
                ['code' => 'MNU-NSI-PTH', 'qty' => 1],
            ],
        ];

        // 35 Transaksi Masa Lalu (29 hari ke belakang)
        $pastTransactions = [];
        for ($i = 35; $i >= 1; $i--) {
            // Sebar dari subDays(29) hingga subDays(1)
            $dayOffset = (int) ceil(($i / 35) * 28);
            $comboIndex = ($i % count($combos));
            $isDinner = ($i % 2 === 0);
            $hour = $isDinner ? 18 : 12;
            $minute = ($i * 7) % 55;

            $date = now()->subDays($dayOffset)->setTime($hour, $minute, 0);
            $orderType = ($i % 3 === 0) ? OrderType::TAKEAWAY : OrderType::DINE_IN;
            $paymentMethod = match ($i % 3) {
                0 => PaymentMethod::CASH,
                1 => PaymentMethod::QRIS,
                default => PaymentMethod::TRANSFER,
            };

            // Beri diskon pada beberapa transaksi
            $discount = in_array($i, [5, 12, 20, 28], true) ? '5000.00' : '0.00';

            // Transaksi #25 dijadikan contoh transaksi kasbon kasir (order yang dicatat ke buku kasbon)
            $isKasbon = ($i === 25);
            $paymentStatus = $isKasbon ? PaymentStatus::PARTIAL : PaymentStatus::PAID;

            $pastTransactions[] = [
                'invoice' => sprintf('TRX-SIM-P%02d', $i),
                'date' => $date,
                'type' => $orderType,
                'method' => $paymentMethod,
                'status' => $paymentStatus,
                'discount' => $discount,
                'items' => $combos[$comboIndex],
                'notes' => $isKasbon ? 'Kasbon makan siang karyawan PT Maju Bersama' : null,
            ];
        }

        // 10 Transaksi Hari Ini (now())
        $todayHours = [
            ['h' => 8, 'm' => 30, 'combo' => 0, 'method' => PaymentMethod::CASH, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
            ['h' => 9, 'm' => 15, 'combo' => 1, 'method' => PaymentMethod::QRIS, 'type' => OrderType::TAKEAWAY, 'disc' => '0.00'],
            ['h' => 10, 'm' => 5, 'combo' => 2, 'method' => PaymentMethod::CASH, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
            ['h' => 11, 'm' => 20, 'combo' => 3, 'method' => PaymentMethod::QRIS, 'type' => OrderType::DINE_IN, 'disc' => '5000.00'],
            ['h' => 11, 'm' => 50, 'combo' => 4, 'method' => PaymentMethod::TRANSFER, 'type' => OrderType::TAKEAWAY, 'disc' => '10000.00'],
            ['h' => 12, 'm' => 15, 'combo' => 0, 'method' => PaymentMethod::QRIS, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
            ['h' => 12, 'm' => 45, 'combo' => 2, 'method' => PaymentMethod::CASH, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
            ['h' => 13, 'm' => 30, 'combo' => 1, 'method' => PaymentMethod::QRIS, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
            ['h' => 15, 'm' => 10, 'combo' => 5, 'method' => PaymentMethod::CASH, 'type' => OrderType::TAKEAWAY, 'disc' => '0.00'],
            ['h' => 17, 'm' => 45, 'combo' => 3, 'method' => PaymentMethod::QRIS, 'type' => OrderType::DINE_IN, 'disc' => '0.00'],
        ];

        $todayTransactions = [];
        foreach ($todayHours as $idx => $th) {
            $date = now()->setTime($th['h'], $th['m'], 0);
            $todayTransactions[] = [
                'invoice' => sprintf('TRX-SIM-T%02d', $idx + 1),
                'date' => $date,
                'type' => $th['type'],
                'method' => $th['method'],
                'status' => PaymentStatus::PAID,
                'discount' => $th['disc'],
                'items' => $combos[$th['combo']],
                'notes' => 'Pelanggan Kasir Warung',
            ];
        }

        $allOrders = array_merge($pastTransactions, $todayTransactions);

        foreach ($allOrders as $ord) {
            $subtotal = 0.00;
            $itemsData = [];

            foreach ($ord['items'] as $itemSpec) {
                $menu = $menus[$itemSpec['code']] ?? null;
                if ($menu === null) {
                    continue;
                }

                $qty = (float) $itemSpec['qty'];
                $price = (float) $menu->selling_price;
                $hpp = (float) $menu->current_hpp;
                $lineSubtotal = $qty * $price;
                $subtotal += $lineSubtotal;

                $itemsData[] = [
                    'menu_id' => $menu->id,
                    'quantity' => number_format($qty, 2, '.', ''),
                    'unit_price' => number_format($price, 2, '.', ''),
                    'unit_hpp' => number_format($hpp, 2, '.', ''),
                    'subtotal_price' => number_format($lineSubtotal, 2, '.', ''),
                    'notes' => null,
                    'created_at' => $ord['date'],
                    'updated_at' => $ord['date'],
                ];
            }

            $discount = (float) $ord['discount'];
            $finalAmount = max(0.00, $subtotal - $discount);
            $isCash = ($ord['method'] === PaymentMethod::CASH);
            $paid = $isCash ? ceil($finalAmount / 10000) * 10000 : $finalAmount;
            if ($paid < $finalAmount) {
                $paid = $finalAmount;
            }
            $change = $paid - $finalAmount;

            /** @var Order $order */
            $order = Order::query()->firstOrNew(['invoice_number' => $ord['invoice']]);
            $order->order_type = $ord['type'];
            $order->status = OrderStatus::COMPLETED;
            $order->payment_status = $ord['status'];
            $order->payment_method = $ord['method'];
            $order->subtotal = number_format($subtotal, 2, '.', '');
            $order->discount_amount = number_format($discount, 2, '.', '');
            $order->final_amount = number_format($finalAmount, 2, '.', '');
            $order->amount_paid = number_format($paid, 2, '.', '');
            $order->change_due = number_format($change, 2, '.', '');
            $order->notes = $ord['notes'];
            $order->cashier_user_id = $cashier->id;
            $order->created_at = $ord['date'];
            $order->updated_at = $ord['date'];
            $order->save();

            // Simpan OrderItem dengan tanggal selaras
            $order->items()->delete();
            foreach ($itemsData as $it) {
                $order->items()->create($it);
            }
        }
    }

    /**
     * 7. Pesanan Katering & Buku Kasbon:
     *    6 pesanan katering, 5 debitur, mutasi append-only, 1 lunas, 2 overdue.
     *
     * @param  array<string, Menu>  $menus
     * @param  array<string, Customer>  $customers
     */
    private function seedCateringOrdersAndLedgers(User $cashier, array $menus, array $customers): void
    {
        $caterings = [
            // 1. Katering Hari Ini (Pengiriman Hari Ini, Status Diproses)
            [
                'invoice' => 'INV-KTR-SIM-01',
                'customer_code' => 'CST-MB-001', // Ibu Rina
                'event_name' => 'Rapat Koordinasi Dinas Pendidikan',
                'event_date' => now()->toDateString(),
                'delivery_time' => '11:30:00',
                'address' => 'Gedung Dinas Pendidikan Lt. 3, Jl. Gatot Subroto Kav. 4',
                'menu_code' => 'KTR-BOX-LKS',
                'pax' => 50,
                'dp' => '500000.00',
                'remaining' => '800000.00',
                'due_date' => now()->addDays(3)->toDateString(),
                'status' => ProductionStatus::PREPARING,
                'created_at' => now()->subDays(2),
            ],
            // 2. Katering 2 Hari Lagi (Mendatang)
            [
                'invoice' => 'INV-KTR-SIM-02',
                'customer_code' => 'CST-MS-002', // Pak Bambang
                'event_name' => 'Syukuran Kantor Baru PT Mega Solusi',
                'event_date' => now()->addDays(2)->toDateString(),
                'delivery_time' => '12:00:00',
                'address' => 'Rukan Grand Panglima Polim No. 8B, Jakarta Selatan',
                'menu_code' => 'KTR-BOX-SLT',
                'pax' => 40,
                'dp' => '400000.00',
                'remaining' => '560000.00',
                'due_date' => now()->addDays(5)->toDateString(),
                'status' => ProductionStatus::PENDING,
                'created_at' => now()->subDays(1),
            ],
            // 3. Katering 4 Hari Lagi (Mendatang)
            [
                'invoice' => 'INV-KTR-SIM-03',
                'customer_code' => 'CST-MT-004', // Ibu Hj. Nurhasanah
                'event_name' => 'Pengajian Rutin Majelis Taklim Al-Ikhlas',
                'event_date' => now()->addDays(4)->toDateString(),
                'delivery_time' => '16:00:00',
                'address' => 'Masjid Jami Al-Ikhlas, Komplek Pertamina Cempaka Putih',
                'menu_code' => 'KTR-BOX-LLE',
                'pax' => 60,
                'dp' => '500000.00',
                'remaining' => '820000.00',
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => ProductionStatus::PENDING,
                'created_at' => now()->subDays(2),
            ],
            // 4. Katering 7 Hari Lagi (LUNAS di awal)
            [
                'invoice' => 'INV-KTR-SIM-04',
                'customer_code' => 'CST-RD-005', // Ibu Ratna Dewi
                'event_name' => 'Arisan Keluarga Besar Bani Sastrowardoyo',
                'event_date' => now()->addDays(7)->toDateString(),
                'delivery_time' => '13:00:00',
                'address' => 'Jl. Cempaka Putih Tengah XX No. 14, Jakarta Pusat',
                'menu_code' => 'KTR-BOX-LKS',
                'pax' => 35,
                'dp' => '910000.00', // Lunas 100%!
                'remaining' => '0.00',
                'due_date' => now()->addDays(7)->toDateString(),
                'status' => ProductionStatus::PENDING,
                'created_at' => now()->subDays(1),
            ],
            // 5. Katering Masa Lalu (OVERDUE 1: Lewat Jatuh Tempo)
            [
                'invoice' => 'INV-KTR-SIM-05',
                'customer_code' => 'CST-KD-003', // Pak Hendra
                'event_name' => 'Seminar Workshop Digital Agency',
                'event_date' => now()->subDays(10)->toDateString(),
                'delivery_time' => '10:00:00',
                'address' => 'The Hive Coworking Lt. 2, Cawang, Jakarta Timur',
                'menu_code' => 'KTR-BOX-LKS',
                'pax' => 50,
                'dp' => '500000.00',
                'remaining' => '800000.00',
                'due_date' => now()->subDays(3)->toDateString(), // OVERDUE!
                'status' => ProductionStatus::DELIVERED,
                'created_at' => now()->subDays(11),
            ],
            // 6. Katering Masa Lalu (OVERDUE 2: Lewat Jatuh Tempo)
            [
                'invoice' => 'INV-KTR-SIM-06',
                'customer_code' => 'CST-MS-002', // Pak Bambang
                'event_name' => 'Gathering Komunitas Otomotif Jabodetabek',
                'event_date' => now()->subDays(15)->toDateString(),
                'delivery_time' => '12:30:00',
                'address' => 'Area Parkir Timur Gelora Bung Karno, Senayan',
                'menu_code' => 'KTR-BOX-SLT',
                'pax' => 75,
                'dp' => '600000.00',
                'remaining' => '1200000.00',
                'due_date' => now()->subDays(5)->toDateString(), // OVERDUE!
                'status' => ProductionStatus::DELIVERED,
                'created_at' => now()->subDays(16),
            ],
        ];

        $cateringOrderModels = [];

        foreach ($caterings as $cat) {
            $customer = $customers[$cat['customer_code']];
            $menu = $menus[$cat['menu_code']];
            $totalAmount = (float) $cat['pax'] * (float) $menu->selling_price;
            $formattedTotal = number_format($totalAmount, 2, '.', '');
            $isPaidOff = ((float) $cat['remaining'] <= 0.00);

            /** @var Order $order */
            $order = Order::query()->firstOrNew(['invoice_number' => $cat['invoice']]);
            $order->order_type = OrderType::CATERING;
            $order->status = OrderStatus::COMPLETED;
            $order->payment_status = $isPaidOff ? PaymentStatus::PAID : PaymentStatus::PARTIAL;
            $order->payment_method = PaymentMethod::TRANSFER;
            $order->subtotal = $formattedTotal;
            $order->discount_amount = '0.00';
            $order->final_amount = $formattedTotal;
            $order->amount_paid = $cat['dp'];
            $order->change_due = '0.00';
            $order->notes = $cat['event_name'];
            $order->cashier_user_id = $cashier->id;
            $order->created_at = $cat['created_at'];
            $order->updated_at = $cat['created_at'];
            $order->save();

            // OrderItem
            $order->items()->delete();
            $order->items()->create([
                'menu_id' => $menu->id,
                'quantity' => number_format($cat['pax'], 2, '.', ''),
                'unit_price' => $menu->selling_price,
                'unit_hpp' => $menu->current_hpp,
                'subtotal_price' => $formattedTotal,
                'notes' => $cat['event_name'],
                'created_at' => $cat['created_at'],
                'updated_at' => $cat['created_at'],
            ]);

            /** @var CateringOrder $cateringOrder */
            $cateringOrder = CateringOrder::query()->updateOrCreate(
                ['order_id' => $order->id],
                [
                    'customer_id' => $customer->id,
                    'event_date' => $cat['event_date'],
                    'delivery_time' => $cat['delivery_time'],
                    'delivery_address' => $cat['address'],
                    'total_pax' => number_format($cat['pax'], 2, '.', ''),
                    'dp_amount' => $cat['dp'],
                    'remaining_balance' => $cat['remaining'],
                    'due_date' => $cat['due_date'],
                    'production_status' => $cat['status'],
                ]
            );

            $cateringOrderModels[$cat['invoice']] = $cateringOrder;
        }

        // Susun Jurnal Buku Besar Piutang (Append-Only)
        $ledgers = [
            // Debitur 1: Ibu Rina (CST-MB-001)
            [
                'customer' => $customers['CST-MB-001'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-01']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '1300000.00',
                'balance_after' => '1300000.00',
                'ref' => 'INV-KTR-SIM-01',
                'notes' => 'Tagihan katering Rapat Koordinasi Dinas Pendidikan',
                'date' => now()->subDays(2),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-MB-001'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-01']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '500000.00',
                'balance_after' => '800000.00',
                'ref' => 'PAY-SIM-001',
                'notes' => 'Pembayaran uang muka (DP) pesanan katering INV-KTR-SIM-01',
                'date' => now()->subDays(2),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer DP Katering via BCA'],
            ],
            [
                'customer' => $customers['CST-MB-001'],
                'catering_id' => null,
                'type' => LedgerType::DEBIT,
                'amount' => '250000.00',
                'balance_after' => '1050000.00',
                'ref' => 'TRX-SIM-P25',
                'notes' => 'Kasbon makan siang tim PT Maju Bersama di warung',
                'date' => now()->subDays(5),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-MB-001'],
                'catering_id' => null,
                'type' => LedgerType::CREDIT,
                'amount' => '200000.00',
                'balance_after' => '850000.00',
                'ref' => 'PAY-SIM-002',
                'notes' => 'Pembayaran angsuran kasbon makan siang',
                'date' => now()->subDays(1),
                'payment' => ['method' => PaymentMethod::CASH, 'notes' => 'Cicilan kasbon tunai di kasir'],
            ],

            // Debitur 2: Pak Bambang (CST-MS-002) - Status: 1 Katering Overdue, 1 Katering Baru
            [
                'customer' => $customers['CST-MS-002'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-06']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '1800000.00',
                'balance_after' => '1800000.00',
                'ref' => 'INV-KTR-SIM-06',
                'notes' => 'Tagihan katering Gathering Otomotif Senayan',
                'date' => now()->subDays(16),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-MS-002'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-06']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '600000.00',
                'balance_after' => '1200000.00',
                'ref' => 'PAY-SIM-003',
                'notes' => 'DP katering Gathering Otomotif INV-KTR-SIM-06',
                'date' => now()->subDays(16),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer DP Mandiri'],
            ],
            [
                'customer' => $customers['CST-MS-002'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-02']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '960000.00',
                'balance_after' => '2160000.00',
                'ref' => 'INV-KTR-SIM-02',
                'notes' => 'Tagihan katering Syukuran Kantor Baru PT Mega Solusi',
                'date' => now()->subDays(1),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-MS-002'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-02']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '400000.00',
                'balance_after' => '1760000.00',
                'ref' => 'PAY-SIM-004',
                'notes' => 'DP katering Syukuran Kantor Baru INV-KTR-SIM-02',
                'date' => now()->subDays(1),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer DP BCA'],
            ],

            // Debitur 3: Pak Hendra (CST-KD-003) - Status: OVERDUE
            [
                'customer' => $customers['CST-KD-003'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-05']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '1300000.00',
                'balance_after' => '1300000.00',
                'ref' => 'INV-KTR-SIM-05',
                'notes' => 'Tagihan katering Seminar Workshop Digital Agency',
                'date' => now()->subDays(11),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-KD-003'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-05']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '500000.00',
                'balance_after' => '800000.00',
                'ref' => 'PAY-SIM-005',
                'notes' => 'DP katering Seminar Workshop INV-KTR-SIM-05',
                'date' => now()->subDays(11),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer DP Mandiri'],
            ],

            // Debitur 4: Ibu Hj. Nurhasanah (CST-MT-004) - Status: Belum Lunas (Dalam Tempo)
            [
                'customer' => $customers['CST-MT-004'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-03']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '1320000.00',
                'balance_after' => '1320000.00',
                'ref' => 'INV-KTR-SIM-03',
                'notes' => 'Tagihan katering Pengajian Majelis Taklim',
                'date' => now()->subDays(2),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-MT-004'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-03']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '500000.00',
                'balance_after' => '820000.00',
                'ref' => 'PAY-SIM-006',
                'notes' => 'DP katering Pengajian INV-KTR-SIM-03',
                'date' => now()->subDays(2),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer DP BSI'],
            ],

            // Debitur 5: Ibu Ratna Dewi (CST-RD-005) - Status: LUNAS!
            [
                'customer' => $customers['CST-RD-005'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-04']->id,
                'type' => LedgerType::DEBIT,
                'amount' => '910000.00',
                'balance_after' => '910000.00',
                'ref' => 'INV-KTR-SIM-04',
                'notes' => 'Tagihan katering Arisan Keluarga Besar Bani Sastrowardoyo',
                'date' => now()->subDays(1),
                'payment' => null,
            ],
            [
                'customer' => $customers['CST-RD-005'],
                'catering_id' => $cateringOrderModels['INV-KTR-SIM-04']->id,
                'type' => LedgerType::CREDIT,
                'amount' => '910000.00',
                'balance_after' => '0.00',
                'ref' => 'PAY-SIM-007',
                'notes' => 'Pelunasan penuh katering Arisan INV-KTR-SIM-04',
                'date' => now()->subDays(1),
                'payment' => ['method' => PaymentMethod::TRANSFER, 'notes' => 'Transfer Pelunasan Penuh via BCA'],
            ],
        ];

        foreach ($ledgers as $led) {
            /** @var Customer $customer */
            $customer = $led['customer'];

            $ledger = ReceivableLedger::query()->where('reference_number', $led['ref'])->first();
            if ($ledger === null) {
                $ledger = new ReceivableLedger;
                $ledger->forceFill([
                    'customer_id' => $customer->id,
                    'catering_order_id' => $led['catering_id'],
                    'transaction_type' => $led['type'],
                    'amount' => $led['amount'],
                    'balance_after' => $led['balance_after'],
                    'reference_number' => $led['ref'],
                    'notes' => $led['notes'],
                    'recorded_by_user_id' => $cashier->id,
                ]);
                $ledger->created_at = $led['date'];
                $ledger->updated_at = $led['date'];
                $ledger->save();
            } else {
                // Perbarui timestamps lewat query builder tanpa memicu event 'updating' Eloquent
                DB::table('receivable_ledgers')->where('id', $ledger->id)->update([
                    'catering_order_id' => $led['catering_id'],
                    'amount' => $led['amount'],
                    'balance_after' => $led['balance_after'],
                    'notes' => $led['notes'],
                    'created_at' => $led['date'],
                    'updated_at' => $led['date'],
                ]);
            }

            // Jika mutasi kredit memiliki rekaman payment
            if ($led['payment'] !== null) {
                Payment::query()->updateOrCreate(
                    ['receivable_ledger_id' => $ledger->id],
                    [
                        'customer_id' => $customer->id,
                        'amount' => $led['amount'],
                        'payment_method' => $led['payment']['method'],
                        'proof_image_url' => null,
                        'payment_date' => $led['date'],
                        'notes' => $led['payment']['notes'],
                        'recorded_by_user_id' => $cashier->id,
                        'created_at' => $led['date'],
                        'updated_at' => $led['date'],
                    ]
                );
            }
        }

        // Sinkronisasi saldo akhir berjalan pelanggan (current_balance)
        $expectedBalances = [
            'CST-MB-001' => '850000.00',  // Ibu Rina
            'CST-MS-002' => '1760000.00', // Pak Bambang (Overdue)
            'CST-KD-003' => '800000.00',  // Pak Hendra (Overdue)
            'CST-MT-004' => '820000.00',  // Ibu Hj. Nurhasanah
            'CST-RD-005' => '0.00',       // Ibu Ratna Dewi (LUNAS)
        ];

        foreach ($expectedBalances as $custCode => $bal) {
            $customer = $customers[$custCode] ?? null;
            if ($customer !== null) {
                $customer->update(['current_balance' => $bal]);
            }
        }
    }

    /**
     * Cetak ringkasan verifikasi hasil seeding ke konsol terminal.
     */
    private function printSummary(): void
    {
        $materialCount = RawMaterial::query()->count();
        $lowStockCount = RawMaterial::query()->lowStock()->count();
        $menuCount = Menu::query()->count();
        $warningMenus = Menu::query()->get()->filter(fn (Menu $m): bool => $m->margin_status === MarginStatus::WARNING)->count();
        $dangerMenus = Menu::query()->get()->filter(fn (Menu $m): bool => $m->margin_status === MarginStatus::DANGER)->count();
        $orderCount = Order::query()->count();
        $cateringCount = CateringOrder::query()->count();
        $procurementCount = Procurement::query()->count();
        $customerCount = Customer::query()->count();
        $ledgerCount = ReceivableLedger::query()->count();
        $paymentCount = Payment::query()->count();

        $this->command?->table(
            ['Modul / Entitas', 'Jumlah Data', 'Keterangan Status'],
            [
                ['Bahan Baku (RawMaterial)', (string) $materialCount, "{$lowStockCount} bahan di bawah stok minimum (Menipis)"],
                ['Katalog Menu & Resep', (string) $menuCount, "{$warningMenus} Waspada, {$dangerMenus} Bahaya, sisanya Sehat"],
                ['Pengadaan Belanja (Procurement)', (string) $procurementCount, '8 transaksi belanja (termasuk 1 hari ini)'],
                ['POS & Katering (Order)', (string) $orderCount, 'Minimal 45 POS + 6 Katering'],
                ['Pesanan Katering (CateringOrder)', (string) $cateringCount, '1 hari ini, 3 mendatang, 2 selesai masa lalu'],
                ['Pelanggan Debitur (Customer)', (string) $customerCount, '1 Lunas (Rp 0), 2 Lewat Tempo (Overdue), 2 Berjalan'],
                ['Jurnal Kasbon (ReceivableLedger)', (string) $ledgerCount, 'Mutasi append-only selaras saldo'],
                ['Riwayat Pembayaran (Payment)', (string) $paymentCount, 'Pembayaran angsuran & pelunasan kasbon'],
            ]
        );

        $this->command?->info('Seeding DemoSimulationSeeder berhasil selesai secara sempurna!');
    }
}
