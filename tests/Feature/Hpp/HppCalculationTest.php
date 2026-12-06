<?php

declare(strict_types=1);

namespace Tests\Feature\Hpp;

use App\Actions\Hpp\CalculateSingleMenuHppAction;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use InvalidArgumentException;

describe('single menu hpp calculation', function (): void {
    it('adds overhead to ingredient cost: 200 g chicken at 38000/kg with 10% overhead is 8360.00', function (): void {
        $ayam = RawMaterial::factory()->create([
            'current_purchase_price' => '38000.00',
            'conversion_factor' => '1000.0000',
        ]);

        $menu = Menu::factory()->create([
            'overhead_percentage' => '10.00',
        ]);

        $item = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $ayam->id,
            'quantity_needed' => '200.0000',
        ]);

        $action = app(CalculateSingleMenuHppAction::class);
        $calculatedHpp = $action->execute($menu);

        // (200 / 1000) * 38000 = 7600.00; overhead 10% = 760.00; total = 8360.00
        expect($calculatedHpp)->toBe('8360.00')
            ->and($menu->fresh()?->current_hpp)->toBe('8360.00')
            ->and($item->fresh()?->subtotal_cost)->toBe('7600.00');
    });

    it('sums multiple ingredients before applying overhead', function (): void {
        $ayam = RawMaterial::factory()->create([
            'current_purchase_price' => '38000.00',
            'conversion_factor' => '1000.0000',
        ]);
        $minyak = RawMaterial::factory()->create([
            'current_purchase_price' => '18000.00',
            'conversion_factor' => '1000.0000',
        ]);

        $menu = Menu::factory()->create([
            'overhead_percentage' => '10.00',
        ]);

        $itemAyam = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $ayam->id,
            'quantity_needed' => '200.0000',
        ]);
        $itemMinyak = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $minyak->id,
            'quantity_needed' => '50.0000',
        ]);

        $action = app(CalculateSingleMenuHppAction::class);
        $hpp = $action->execute($menu);

        // Ayam: 7600.00; Minyak: 900.00; Total bahan: 8500.00; Overhead 10% (850.00) = 9350.00
        expect($hpp)->toBe('9350.00')
            ->and($menu->fresh()?->current_hpp)->toBe('9350.00')
            ->and($itemAyam->fresh()?->subtotal_cost)->toBe('7600.00')
            ->and($itemMinyak->fresh()?->subtotal_cost)->toBe('900.00');
    });

    it('returns zero for a menu without recipe items', function (): void {
        $menu = Menu::factory()->create([
            'current_hpp' => '5000.00',
        ]);

        $action = app(CalculateSingleMenuHppAction::class);
        $hpp = $action->execute($menu);

        expect($hpp)->toBe('0.00')
            ->and($menu->fresh()?->current_hpp)->toBe('0.00');
    });

    it('keeps four decimal quantities precise and rounds each item to two decimals', function (): void {
        $material = RawMaterial::factory()->create([
            'current_purchase_price' => '38000.00',
            'conversion_factor' => '1000.0000',
        ]);

        $menu = Menu::factory()->create([
            'overhead_percentage' => '0.00',
        ]);

        $item = RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
            'quantity_needed' => '0.0250',
        ]);

        $action = app(CalculateSingleMenuHppAction::class);
        $hpp = $action->execute($menu);

        // 0.0250 * 38000 / 1000 = 0.95
        expect($hpp)->toBe('0.95')
            ->and($item->fresh()?->subtotal_cost)->toBe('0.95');
    });

    it('recalculates with the current price on repeated runs', function (): void {
        $material = RawMaterial::factory()->create([
            'current_purchase_price' => '38000.00',
            'conversion_factor' => '1000.0000',
        ]);
        $menu = Menu::factory()->create([
            'overhead_percentage' => '10.00',
        ]);
        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
            'quantity_needed' => '200.0000',
        ]);

        $action = app(CalculateSingleMenuHppAction::class);
        $action->execute($menu);

        $material->update(['current_purchase_price' => '40000.00']);
        $menu->refresh();

        // 200/1000 * 40000 = 8000.00; overhead 10% = 8800.00
        expect($action->execute($menu))->toBe('8800.00');
    });

    it('rejects a non-positive conversion factor', function (): void {
        $material = RawMaterial::factory()->create([
            'conversion_factor' => '0.0000',
        ]);
        $menu = Menu::factory()->create();
        RecipeItem::factory()->create([
            'menu_id' => $menu->id,
            'raw_material_id' => $material->id,
            'quantity_needed' => '200.0000',
        ]);

        expect(fn () => app(CalculateSingleMenuHppAction::class)->execute($menu))
            ->toThrow(InvalidArgumentException::class);
    });
});
