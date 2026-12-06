<?php

declare(strict_types=1);

namespace Tests\Feature\Hpp;

use App\Enums\MarginStatus;
use App\Enums\MenuCategory;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use Illuminate\Database\QueryException;

describe('menu casts and attributes', function (): void {
    it('casts attributes to their correct enum, decimal, and boolean types', function (): void {
        $menu = Menu::factory()->create([
            'category' => MenuCategory::MAKANAN,
            'selling_price' => '25000.00',
            'current_hpp' => '15000.00',
            'overhead_percentage' => '10.00',
            'target_margin_percentage' => '35.00',
            'is_active' => true,
        ]);

        $fresh = $menu->fresh();

        expect($fresh)->not->toBeNull()
            ->and($fresh->category)->toBe(MenuCategory::MAKANAN)
            ->and($fresh->category->label())->toBe('Makanan')
            ->and($fresh->selling_price)->toBe('25000.00')
            ->and($fresh->current_hpp)->toBe('15000.00')
            ->and($fresh->overhead_percentage)->toBe('10.00')
            ->and($fresh->target_margin_percentage)->toBe('35.00')
            ->and($fresh->is_active)->toBeTrue();
    });

    it('casts recipe item attributes to exact decimal precision', function (): void {
        $recipe = RecipeItem::factory()->create([
            'quantity_needed' => '0.2500',
            'unit' => 'kg',
            'subtotal_cost' => '9500.00',
        ]);

        $fresh = $recipe->fresh();

        expect($fresh)->not->toBeNull()
            ->and($fresh->quantity_needed)->toBe('0.2500')
            ->and($fresh->unit)->toBe('kg')
            ->and($fresh->subtotal_cost)->toBe('9500.00');
    });
});

describe('relationships', function (): void {
    it('links menu, recipe items, and raw materials correctly', function (): void {
        $menu = Menu::factory()->create(['name' => 'Ayam Goreng Lengkuas']);
        $ayam = RawMaterial::factory()->create(['name' => 'Ayam Ras Segar']);
        $minyak = RawMaterial::factory()->create(['name' => 'Minyak Goreng']);

        $itemAyam = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $ayam->id,
            'quantity_needed' => '200.0000',
            'unit' => 'gram',
            'subtotal_cost' => '7600.00',
        ]);

        $itemMinyak = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $minyak->id,
            'quantity_needed' => '50.0000',
            'unit' => 'ml',
            'subtotal_cost' => '900.00',
        ]);

        expect($menu->recipeItems)->toHaveCount(2)
            ->and($menu->rawMaterials)->toHaveCount(2)
            ->and($menu->rawMaterials->pluck('id')->all())->toEqualCanonicalizing([$ayam->id, $minyak->id])
            ->and($itemAyam->menu->id)->toBe($menu->id)
            ->and($itemAyam->rawMaterial->id)->toBe($ayam->id)
            ->and($ayam->recipeItems)->toHaveCount(1)
            ->and($ayam->recipeItems->first()->id)->toBe($itemAyam->id);

        $pivot = $menu->rawMaterials->firstWhere('id', $ayam->id)?->pivot;
        expect($pivot)->not->toBeNull()
            ->and((string) $pivot->quantity_needed)->toBe('200.0000')
            ->and($pivot->unit)->toBe('gram');
    });
});

describe('accessors via CalculateMenuMarginAction', function (): void {
    it('calculates margin percentage, status, and recommended price', function (): void {
        $menu = Menu::factory()->create([
            'selling_price' => '20000.00',
            'current_hpp' => '12000.00',
            'target_margin_percentage' => '35.00',
        ]);

        // margin = (20000 - 12000) / 20000 * 100 = 40.00%
        expect($menu->margin_percentage)->toBe('40.00')
            ->and($menu->margin_status)->toBe(MarginStatus::SAFE)
            // recommended = 12000 / (1 - 0.35) = 12000 / 0.65 = 18461.54
            ->and($menu->recommended_price)->toBe('18461.54');
    });

    it('returns warning when margin is thin and danger when eroded', function (): void {
        $warning = Menu::factory()->create([
            'selling_price' => '15000.00',
            'current_hpp' => '11000.00', // margin = 26.67% (antara 20% dan 35%)
            'target_margin_percentage' => '35.00',
        ]);
        $danger = Menu::factory()->create([
            'selling_price' => '15000.00',
            'current_hpp' => '13000.00', // margin = 13.33% (< 20%)
            'target_margin_percentage' => '35.00',
        ]);

        expect($warning->margin_status)->toBe(MarginStatus::WARNING)
            ->and($danger->margin_status)->toBe(MarginStatus::DANGER);
    });

    it('handles selling price zero safely', function (): void {
        $menu = Menu::factory()->create([
            'selling_price' => '0.00',
            'current_hpp' => '5000.00',
        ]);

        expect($menu->margin_percentage)->toBe('0.00')
            ->and($menu->margin_status)->toBe(MarginStatus::DANGER);
    });
});

describe('database constraints and foreign key integrity', function (): void {
    it('cascades delete from menu to recipe items', function (): void {
        $menu = Menu::factory()->create();
        $material = RawMaterial::factory()->create();
        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
        ]);

        expect(RecipeItem::query()->where('menu_id', $menu->id)->count())->toBe(1);

        $menu->delete();

        expect(RecipeItem::query()->where('menu_id', $menu->id)->count())->toBe(0)
            ->and(RawMaterial::query()->whereKey($material->id)->exists())->toBeTrue();
    });

    it('restricts deleting a raw material that is referenced by recipe items', function (): void {
        $menu = Menu::factory()->create();
        $material = RawMaterial::factory()->create();
        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
        ]);

        expect(fn () => $material->delete())->toThrow(QueryException::class);
    });

    it('enforces unique menu_id and raw_material_id composite constraint', function (): void {
        $menu = Menu::factory()->create();
        $material = RawMaterial::factory()->create();

        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
        ]);

        expect(fn () => RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
        ]))->toThrow(QueryException::class);
    });
});
