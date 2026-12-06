<?php

declare(strict_types=1);

namespace Tests\Feature\Inventory;

use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\UnitConversion;
use App\Models\User;
use Database\Seeders\RawMaterialSeeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

describe('raw material casts and attributes', function (): void {
    it('casts attributes to their correct enum and decimal types', function (): void {
        $material = RawMaterial::factory()->create([
            'category' => RawMaterialCategory::UNGGAS,
            'conversion_factor' => '1000.0000',
            'min_stock' => '500.00',
            'current_stock' => '2500.50',
            'current_purchase_price' => '38000.00',
        ]);

        $fresh = $material->fresh();

        expect($fresh)->not->toBeNull()
            ->and($fresh->category)->toBe(RawMaterialCategory::UNGGAS)
            ->and($fresh->category->label())->toBe('Unggas')
            ->and($fresh->conversion_factor)->toBe('1000.0000')
            ->and($fresh->min_stock)->toBe('500.00')
            ->and($fresh->current_stock)->toBe('2500.50')
            ->and($fresh->current_purchase_price)->toBe('38000.00');
    });
});

describe('lowStock scope', function (): void {
    it('filters raw materials where current stock is at or below minimum stock', function (): void {
        $belowMin = RawMaterial::factory()->create([
            'min_stock' => '500.00',
            'current_stock' => '499.99',
        ]);

        $atMin = RawMaterial::factory()->create([
            'min_stock' => '500.00',
            'current_stock' => '500.00',
        ]);

        $aboveMin = RawMaterial::factory()->create([
            'min_stock' => '500.00',
            'current_stock' => '500.01',
        ]);

        $results = RawMaterial::query()->lowStock()->pluck('id');

        expect($results)->toContain($belowMin->id)
            ->and($results)->toContain($atMin->id)
            ->and($results)->not->toContain($aboveMin->id);
    });
});

describe('relationships', function (): void {
    it('has many unit conversions and price logs', function (): void {
        $user = User::factory()->kitchen()->create();
        $material = RawMaterial::factory()->create();

        $conversion = UnitConversion::factory()->create([
            'raw_material_id' => $material->id,
            'from_unit' => 'peti',
            'to_unit' => 'butir',
            'conversion_multiplier' => '160.0000',
        ]);

        $priceLog = RawMaterialPriceLog::factory()->create([
            'raw_material_id' => $material->id,
            'recorded_by_user_id' => $user->id,
            'old_price' => '35000.00',
            'new_price' => '38000.00',
        ]);

        expect($material->unitConversions)->toHaveCount(1)
            ->and($material->unitConversions->first()?->id)->toBe($conversion->id)
            ->and($conversion->rawMaterial->id)->toBe($material->id)
            ->and($conversion->conversion_multiplier)->toBe('160.0000')
            ->and($material->priceLogs)->toHaveCount(1)
            ->and($material->priceLogs->first()?->id)->toBe($priceLog->id)
            ->and($priceLog->rawMaterial->id)->toBe($material->id)
            ->and($priceLog->recordedBy->id)->toBe($user->id);
    });
});

describe('raw material price log append-only protection', function (): void {
    it('refuses to update an existing price log via model event', function (): void {
        $log = RawMaterialPriceLog::factory()->create();

        expect(fn () => $log->update(['new_price' => '40000.00']))
            ->toThrow(RuntimeException::class, 'RawMaterialPriceLog bersifat append-only dan tidak boleh diubah.');

        expect($log->fresh()->new_price)->toBe('38000.00');
    });

    it('refuses to delete an existing price log via model event', function (): void {
        $log = RawMaterialPriceLog::factory()->create();

        expect(fn () => $log->delete())
            ->toThrow(RuntimeException::class, 'RawMaterialPriceLog bersifat append-only dan tidak boleh dihapus.');

        expect(RawMaterialPriceLog::find($log->id))->not->toBeNull();
    });

    it('allows database-level cascade deletion when parent raw material is deleted', function (): void {
        $material = RawMaterial::factory()->create();
        $log = RawMaterialPriceLog::factory()->create(['raw_material_id' => $material->id]);

        DB::table('raw_materials')->where('id', $material->id)->delete();

        expect(RawMaterialPriceLog::find($log->id))->toBeNull();
    });
});

describe('seeder', function (): void {
    it('seeds the initial 5 materials according to SCHEMA 7.2', function (): void {
        $this->seed(RawMaterialSeeder::class);

        $codes = ['MAT-AYM-01', 'MAT-BRS-01', 'MAT-MYK-01', 'MAT-CBR-01', 'MAT-TLR-01'];

        foreach ($codes as $code) {
            expect(RawMaterial::where('code', $code)->exists())->toBeTrue();
        }

        $ayam = RawMaterial::where('code', 'MAT-AYM-01')->firstOrFail();
        expect($ayam->standard_unit)->toBe('gram')
            ->and($ayam->purchase_unit)->toBe('kg')
            ->and($ayam->conversion_factor)->toBe('1000.0000')
            ->and($ayam->current_purchase_price)->toBe('38000.00');
    });
});
