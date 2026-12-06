<?php

declare(strict_types=1);

namespace Tests\Feature\Catering;

use App\Actions\Catering\AdvanceProductionStatusAction;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();
    $this->customer = Customer::factory()->create();

    $this->ayam = RawMaterial::factory()->create([
        'code' => 'MAT-AYM-01',
        'name' => 'Ayam Ras Segar',
        'current_stock' => '5000.00',
    ]);

    $this->menu = Menu::factory()->create([
        'selling_price' => '25000.00',
        'current_hpp' => '10000.00',
        'is_active' => true,
    ]);

    RecipeItem::factory()->create([
        'menu_id' => $this->menu->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
        'unit' => 'gram',
        'subtotal_cost' => '7600.00',
    ]);

    $this->order = Order::factory()->catering()->create([
        'final_amount' => '250000.00',
    ]);

    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'menu_id' => $this->menu->id,
        'quantity' => '10.00',
        'unit_price' => '25000.00',
        'unit_hpp' => '10000.00',
        'subtotal_price' => '250000.00',
    ]);

    $this->cateringOrder = CateringOrder::factory()->create([
        'order_id' => $this->order->id,
        'customer_id' => $this->customer->id,
        'production_status' => ProductionStatus::PENDING,
        'remaining_balance' => '250000.00',
    ]);
});

describe('AdvanceProductionStatusAction', function (): void {
    it('memajukan status produksi dari PENDING ke PREPARING dan memotong stok bahan baku', function (): void {
        $action = app(AdvanceProductionStatusAction::class);

        expect($this->ayam->fresh()->current_stock)->toBe('5000.00');

        $updated = $action->execute($this->cateringOrder, ProductionStatus::PREPARING);

        expect($updated->production_status)->toBe(ProductionStatus::PREPARING);

        // Stok ayam berkurang 10 * 200 = 2000 gram -> 3000.00 gram
        expect($this->ayam->fresh()->current_stock)->toBe('3000.00');
    });

    it('memajukan status produksi dari PREPARING ke DELIVERED tanpa memotong stok kembali', function (): void {
        $this->cateringOrder->update(['production_status' => ProductionStatus::PREPARING]);
        $action = app(AdvanceProductionStatusAction::class);

        $updated = $action->execute($this->cateringOrder, ProductionStatus::DELIVERED);

        expect($updated->production_status)->toBe(ProductionStatus::DELIVERED)
            ->and($this->ayam->fresh()->current_stock)->toBe('5000.00');
    });

    it('menolak lompat status langsung dari PENDING ke DELIVERED', function (): void {
        $action = app(AdvanceProductionStatusAction::class);

        expect(fn () => $action->execute($this->cateringOrder, ProductionStatus::DELIVERED))
            ->toThrow(ValidationException::class);
    });

    it('menolak transisi mundur jika pesanan sudah berstatus DELIVERED', function (): void {
        $this->cateringOrder->update(['production_status' => ProductionStatus::DELIVERED]);
        $action = app(AdvanceProductionStatusAction::class);

        expect(fn () => $action->execute($this->cateringOrder, ProductionStatus::PREPARING))
            ->toThrow(ValidationException::class);
    });
});
