<?php

declare(strict_types=1);

namespace Tests\Feature\Procurement;

use App\Actions\Procurement\RecordProcurementAction;
use App\Models\Menu;
use App\Models\Procurement;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\RecipeItem;
use App\Models\UnitConversion;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use InvalidArgumentException;
use Tests\Fakes\FakeMediaService;

beforeEach(function (): void {
    $this->kitchen = User::factory()->kitchen()->create();

    $this->fakeMedia = new FakeMediaService;
    app()->instance(MediaServiceInterface::class, $this->fakeMedia);

    $this->action = app(RecordProcurementAction::class);
});

describe('RecordProcurementAction', function (): void {
    it('menambah stok fisik bahan baku sesuai satuan belanja', function (): void {
        $material = RawMaterial::factory()->create([
            'name' => 'Daging Ayam Ras Segar',
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'current_stock' => '500.00',
            'current_purchase_price' => '38000.00',
        ]);

        $payload = [
            'supplier_name' => 'Lapak Ayam Berkah Pasar Induk',
            'purchase_date' => now()->toDateString(),
            'notes' => 'Belanja ayam potong pagi',
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '2.00',
                    'unit' => 'kg',
                    'unit_price' => '38000.00',
                ],
            ],
        ];

        $procurement = $this->action->execute($this->kitchen, $payload);

        expect($procurement)->toBeInstanceOf(Procurement::class)
            ->and($procurement->invoice_code)->toMatch('/^PRC-\d{8}-\d{4}$/')
            ->and($procurement->total_amount)->toBe('76000.00')
            ->and($procurement->items)->toHaveCount(1);

        $material->refresh();
        // 500 + (2 kg * 1000 gram) = 2500 gram
        expect($material->current_stock)->toBe('2500.00');
    });

    it('mencatat log riwayat harga saat harga pasar berubah', function (): void {
        $material = RawMaterial::factory()->create([
            'name' => 'Daging Ayam Ras Segar',
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'current_stock' => '1000.00',
            'current_purchase_price' => '38000.00',
        ]);

        $payload = [
            'supplier_name' => 'Lapak Ayam Berkah',
            'purchase_date' => now()->toDateString(),
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '3.00',
                    'unit' => 'kg',
                    'unit_price' => '42000.00',
                ],
            ],
        ];

        $this->action->execute($this->kitchen, $payload);

        $material->refresh();
        expect($material->current_purchase_price)->toBe('42000.00');

        $log = RawMaterialPriceLog::query()->where('raw_material_id', $material->id)->latest('recorded_at')->first();
        expect($log)->not->toBeNull()
            ->and($log->old_price)->toBe('38000.00')
            ->and($log->new_price)->toBe('42000.00')
            ->and($log->recorded_by_user_id)->toBe($this->kitchen->id);
    });

    it('memicu rekalkulasi HPP otomatis pada menu yang terdampak', function (): void {
        $material = RawMaterial::factory()->create([
            'name' => 'Daging Ayam Ras',
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'current_purchase_price' => '38000.00',
        ]);

        $menu = Menu::factory()->create([
            'name' => 'Ayam Goreng Lengkuas',
            'overhead_percentage' => '10.00',
            'current_hpp' => '8360.00',
        ]);

        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
            'quantity_needed' => '200.0000',
            'unit' => 'gram',
            'subtotal_cost' => '7600.00',
        ]);

        // Harga baru naik jadi 45.000 / kg
        $payload = [
            'supplier_name' => 'Agen Unggas Segar',
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '5.00',
                    'unit' => 'kg',
                    'unit_price' => '45000.00',
                ],
            ],
        ];

        $this->action->execute($this->kitchen, $payload);

        // HPP baru: (200g / 1000 * 45000) * 1.10 = 9000 * 1.10 = 9900.00
        $menu->refresh();
        expect($menu->current_hpp)->toBe('9900.00');
    });

    it('membuat nomor dokumen berurutan dan rollback saat terjadi kegagalan transaksi', function (): void {
        $material = RawMaterial::factory()->create([
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
            'current_stock' => '100.00',
        ]);

        $payload1 = [
            'supplier_name' => 'Toko Sembako 1',
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '1.00',
                    'unit' => 'kg',
                    'unit_price' => '20000.00',
                ],
            ],
        ];

        $payload2 = [
            'supplier_name' => 'Toko Sembako 2',
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '1.00',
                    'unit' => 'kg',
                    'unit_price' => '20000.00',
                ],
            ],
        ];

        $prc1 = $this->action->execute($this->kitchen, $payload1);
        $prc2 = $this->action->execute($this->kitchen, $payload2);

        expect($prc1->invoice_code)->toEndWith('0001')
            ->and($prc2->invoice_code)->toEndWith('0002');

        // Transaksi gagal karena material tidak ada
        $failedPayload = [
            'supplier_name' => 'Toko Gagal',
            'items' => [
                [
                    'raw_material_id' => 999999,
                    'quantity' => '1.00',
                    'unit' => 'kg',
                    'unit_price' => '20000.00',
                ],
            ],
        ];

        expect(fn () => $this->action->execute($this->kitchen, $failedPayload))
            ->toThrow(InvalidArgumentException::class);

        // Pastikan jumlah dokumen pengadaan tetap 2 dan stok material tidak bertambah
        expect(Procurement::count())->toBe(2);
        $material->refresh();
        expect($material->current_stock)->toBe('2100.00');
    });

    it('mengunggah berkas nota belanja pasar ke Cloudinary tata-kula/receipts', function (): void {
        $material = RawMaterial::factory()->create([
            'standard_unit' => 'gram',
            'purchase_unit' => 'kg',
            'conversion_factor' => '1000.0000',
        ]);

        $fakeFile = UploadedFile::fake()->image('nota_pasar.jpg');

        $payload = [
            'supplier_name' => 'Lapak Sayur Bu Siti',
            'items' => [
                [
                    'raw_material_id' => $material->id,
                    'quantity' => '1.00',
                    'unit' => 'kg',
                    'unit_price' => '15000.00',
                ],
            ],
        ];

        $procurement = $this->action->execute($this->kitchen, $payload, $fakeFile);

        $this->fakeMedia->assertUploadedTo('tata-kula/receipts');
        expect($procurement->receipt_image_url)->toContain('nota_pasar.webp');
    });

    it('menangani konversi satuan alternatif seperti peti ke butir', function (): void {
        $telur = RawMaterial::factory()->create([
            'name' => 'Telur Ayam Ras',
            'standard_unit' => 'butir',
            'purchase_unit' => 'kg',
            'conversion_factor' => '16.0000',
            'current_stock' => '0.00',
            'current_purchase_price' => '32000.00',
        ]);

        UnitConversion::factory()->create([
            'raw_material_id' => $telur->id,
            'from_unit' => 'peti',
            'to_unit' => 'butir',
            'conversion_multiplier' => '160.0000',
        ]);

        $payload = [
            'supplier_name' => 'Agen Telur Berkah',
            'items' => [
                [
                    'raw_material_id' => $telur->id,
                    'quantity' => '1.00',
                    'unit' => 'peti',
                    'unit_price' => '300000.00',
                ],
            ],
        ];

        $this->action->execute($this->kitchen, $payload);

        $telur->refresh();
        // Stok bertambah 160 butir
        expect($telur->current_stock)->toBe('160.00');

        // Harga per kg dinormalisasi: 300.000 * 16 / 160 = 30.000 per kg
        expect($telur->current_purchase_price)->toBe('30000.00');
    });
});
