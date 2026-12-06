<?php

declare(strict_types=1);

use App\Actions\Inventory\ResolveUnitMultiplierAction;
use App\Models\RawMaterial;
use App\Models\UnitConversion;
use Database\Seeders\RawMaterialSeeder;

beforeEach(function () {
    $this->seed(RawMaterialSeeder::class);
    $this->resolve = app(ResolveUnitMultiplierAction::class);
});

describe('resolve unit multiplier', function () {
    it('returns 1 for the standard unit', function () {
        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();

        expect((string) $this->resolve->execute($ayam, 'gram'))->toBe('1.0000');
    });

    it('returns the conversion factor for the purchase unit', function () {
        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();
        $telur = RawMaterial::where('code', 'MAT-TLR-01')->firstOrFail();

        expect((string) $this->resolve->execute($ayam, 'kg'))->toBe('1000.0000')
            ->and((string) $this->resolve->execute($telur, 'peti'))->toBe('160.0000');
    });

    it('uses a unit_conversions row for an alternative unit', function () {
        $telur = RawMaterial::where('code', 'MAT-TLR-01')->firstOrFail();
        UnitConversion::factory()->create([
            'raw_material_id' => $telur->id,
            'from_unit' => 'tray',
            'to_unit' => 'butir',
            'conversion_multiplier' => '30.0000',
        ]);

        expect((string) $this->resolve->execute($telur, 'tray'))->toBe('30.0000');
    });

    it('matches units case-insensitively and ignores surrounding spaces', function () {
        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();

        expect((string) $this->resolve->execute($ayam, ' KG '))->toBe('1000.0000');
    });

    it('does not use a conversion that belongs to another material', function () {
        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();
        $telur = RawMaterial::where('code', 'MAT-TLR-01')->firstOrFail();
        UnitConversion::factory()->create([
            'raw_material_id' => $telur->id,
            'from_unit' => 'tray',
            'to_unit' => 'butir',
            'conversion_multiplier' => '30.0000',
        ]);

        expect(fn () => $this->resolve->execute($ayam, 'tray'))
            ->toThrow(InvalidArgumentException::class);
    });

    it('rejects an unknown unit', function () {
        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();

        expect(fn () => $this->resolve->execute($ayam, 'karung'))
            ->toThrow(InvalidArgumentException::class, 'Satuan [karung] tidak dikenal untuk bahan baku [Ayam Ras Segar].');
    });

    it('reads loaded conversions without extra queries', function () {
        $telur = RawMaterial::where('code', 'MAT-TLR-01')->firstOrFail();
        UnitConversion::factory()->create([
            'raw_material_id' => $telur->id,
            'from_unit' => 'tray',
            'to_unit' => 'butir',
            'conversion_multiplier' => '30.0000',
        ]);
        $telur->load('unitConversions');

        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        expect((string) $this->resolve->execute($telur, 'tray'))->toBe('30.0000')
            ->and($queries)->toBe(0);
    });
});
