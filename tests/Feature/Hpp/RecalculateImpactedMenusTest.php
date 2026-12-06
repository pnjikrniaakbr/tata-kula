<?php

declare(strict_types=1);

namespace Tests\Feature\Hpp;

use App\Actions\Hpp\RecalculateAllImpactedMenusAction;
use App\Actions\Inventory\UpdateRawMaterialPriceAction;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;

beforeEach(function (): void {
    $this->ayam = RawMaterial::factory()->create([
        'current_purchase_price' => '38000.00',
        'conversion_factor' => '1000.0000',
    ]);
    $this->beras = RawMaterial::factory()->create([
        'current_purchase_price' => '14000.00',
        'conversion_factor' => '1000.0000',
    ]);

    $this->ayamGoreng = Menu::factory()->create(['overhead_percentage' => '10.00', 'current_hpp' => '0.00']);
    $this->nasiPutih = Menu::factory()->create(['overhead_percentage' => '10.00', 'current_hpp' => '0.00']);

    $this->ayamItem = RecipeItem::factory()->create([
        'menu_id' => $this->ayamGoreng->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
    ]);
    RecipeItem::factory()->create([
        'menu_id' => $this->nasiPutih->id,
        'raw_material_id' => $this->beras->id,
        'quantity_needed' => '150.0000',
    ]);
});

describe('recalculate impacted menus action', function (): void {
    it('updates only menus that use the given raw materials and returns the count', function (): void {
        $count = app(RecalculateAllImpactedMenusAction::class)->execute([$this->ayam->id]);

        expect($count)->toBe(1)
            ->and($this->ayamGoreng->fresh()?->current_hpp)->toBe('8360.00')
            ->and($this->nasiPutih->fresh()?->current_hpp)->toBe('0.00');
    });

    it('counts a menu once even when it uses several affected materials', function (): void {
        RecipeItem::factory()->create([
            'menu_id' => $this->ayamGoreng->id,
            'raw_material_id' => $this->beras->id,
            'quantity_needed' => '100.0000',
        ]);

        $count = app(RecalculateAllImpactedMenusAction::class)->execute([$this->ayam->id, $this->beras->id]);

        expect($count)->toBe(2);
    });

    it('returns zero for an empty id list or unused materials', function (): void {
        $unused = RawMaterial::factory()->create();
        $action = app(RecalculateAllImpactedMenusAction::class);

        expect($action->execute([]))->toBe(0)
            ->and($action->execute([$unused->id]))->toBe(0);
    });
});

describe('price update triggers recalculation', function (): void {
    it('recalculates hpp of related menus when a price changes', function (): void {
        app(UpdateRawMaterialPriceAction::class)->execute($this->ayam, '40000.00', User::factory()->create());

        // 200/1000*40000 = 8000; x1.10 = 8800.00
        expect($this->ayamGoreng->fresh()?->current_hpp)->toBe('8800.00')
            ->and($this->nasiPutih->fresh()?->current_hpp)->toBe('0.00')
            ->and($this->ayamItem->fresh()?->subtotal_cost)->toBe('8000.00');
    });

    it('does not touch menus when the price is unchanged', function (): void {
        $log = app(UpdateRawMaterialPriceAction::class)->execute($this->ayam, '38000.00', User::factory()->create());

        expect($log)->toBeNull()
            ->and($this->ayamGoreng->fresh()?->current_hpp)->toBe('0.00');
    });
});
