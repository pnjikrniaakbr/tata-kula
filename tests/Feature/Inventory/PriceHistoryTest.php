<?php

declare(strict_types=1);

namespace Tests\Feature\Inventory;

use App\Actions\Inventory\BuildPriceTrendAction;
use App\Livewire\Procurement\RawMaterialInventoryTable;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->kitchen = User::factory()->kitchen()->create();
    $this->owner = User::factory()->owner()->create();
    $this->cashier = User::factory()->cashier()->create();

    $this->material = RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Daging Ayam Ras Segar',
        'purchase_unit' => 'kg',
        'standard_unit' => 'gram',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '42000.00',
    ]);
});

describe('BuildPriceTrendAction', function (): void {
    it('mengembalikan entries kosong dan summary null jika bahan belum memiliki log harga', function (): void {
        $result = app(BuildPriceTrendAction::class)->execute($this->material);

        expect($result['entries'])->toBeEmpty()
            ->and($result['summary'])->toBeNull();
    });

    it('menghitung tren harga berurutan dari terbaru dan persentase kenaikan/penurunan secara presisi', function (): void {
        $base = CarbonImmutable::parse('2026-11-01 08:00:00');

        // Log 1: 35.000 -> 38.500 (+10.00%)
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $this->material->id,
            'old_price' => '35000.00',
            'new_price' => '38500.00',
            'source_note' => 'Pasar Pagi 1',
            'recorded_by_user_id' => $this->kitchen->id,
            'recorded_at' => $base,
        ]);

        // Log 2: 38.500 -> 34.650 (-10.00%)
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $this->material->id,
            'old_price' => '38500.00',
            'new_price' => '34650.00',
            'source_note' => 'Pasar Pagi 2',
            'recorded_by_user_id' => $this->kitchen->id,
            'recorded_at' => $base->addDays(2),
        ]);

        // Log 3: 34.650 -> 42.000 (+21.21%)
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $this->material->id,
            'old_price' => '34650.00',
            'new_price' => '42000.00',
            'source_note' => 'Pasar Pagi 3',
            'recorded_by_user_id' => $this->kitchen->id,
            'recorded_at' => $base->addDays(5),
        ]);

        $result = app(BuildPriceTrendAction::class)->execute($this->material);

        expect($result['entries'])->toHaveCount(3);

        // Terurut terbaru pertama: Log 3
        $firstEntry = $result['entries'][0];
        expect($firstEntry['log']->new_price)->toBe('42000.00')
            ->and($firstEntry['direction'])->toBe('up')
            ->and($firstEntry['change_percent'])->toBe('21.21');

        // Log 2: penurunan
        $secondEntry = $result['entries'][1];
        expect($secondEntry['log']->new_price)->toBe('34650.00')
            ->and($secondEntry['direction'])->toBe('down')
            ->and($secondEntry['change_percent'])->toBe('-10.00');

        // Log 1: kenaikan pertama
        $thirdEntry = $result['entries'][2];
        expect($thirdEntry['log']->new_price)->toBe('38500.00')
            ->and($thirdEntry['direction'])->toBe('up')
            ->and($thirdEntry['change_percent'])->toBe('10.00');

        // Ringkasan: pertama = 35.000, terkini = 42.000 (+20.00%), terendah = 34.650, tertinggi = 42.000
        $summary = $result['summary'];
        expect($summary)->not->toBeNull()
            ->and($summary['first_price'])->toBe('35000.00')
            ->and($summary['latest_price'])->toBe('42000.00')
            ->and($summary['lowest_price'])->toBe('34650.00')
            ->and($summary['highest_price'])->toBe('42000.00')
            ->and($summary['overall_change_percent'])->toBe('20.00')
            ->and($summary['overall_direction'])->toBe('up');
    });

    it('menangani harga lama bernilai nol secara aman tanpa division by zero', function (): void {
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $this->material->id,
            'old_price' => '0.00',
            'new_price' => '25000.00',
            'source_note' => 'Input awal',
            'recorded_by_user_id' => $this->kitchen->id,
            'recorded_at' => now(),
        ]);

        $result = app(BuildPriceTrendAction::class)->execute($this->material);

        expect($result['entries'])->toHaveCount(1)
            ->and($result['entries'][0]['change_percent'])->toBeNull()
            ->and($result['entries'][0]['direction'])->toBe('up')
            ->and($result['summary']['overall_change_percent'])->toBeNull();
    });
});

describe('UI Panel Riwayat Fluktuasi Harga (RawMaterialInventoryTable)', function (): void {
    it('menampilkan riwayat fluktuasi harga dan selisih persen saat modal dibuka', function (): void {
        RawMaterialPriceLog::query()->create([
            'raw_material_id' => $this->material->id,
            'old_price' => '30000.00',
            'new_price' => '36000.00', // +20%
            'source_note' => 'Lapak Berkah',
            'recorded_by_user_id' => $this->kitchen->id,
            'recorded_at' => now(),
        ]);

        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('viewLogs', $this->material->id)
            ->assertSet('viewingLogId', $this->material->id)
            ->assertSee('Riwayat Fluktuasi Harga Beli')
            ->assertSee('Daging Ayam Ras Segar')
            ->assertSee('20,00%')
            ->assertSee('Lapak Berkah');
    });

    it('menampilkan placeholder jika bahan belum memiliki log harga', function (): void {
        Livewire::actingAs($this->kitchen)
            ->test(RawMaterialInventoryTable::class)
            ->call('viewLogs', $this->material->id)
            ->assertSee('Belum ada riwayat perubahan harga untuk bahan baku ini.');
    });
});
