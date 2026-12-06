<?php

declare(strict_types=1);

namespace Tests\Feature\Catering;

use App\Actions\Catering\AdvanceProductionStatusAction;
use App\Actions\Catering\CreateCateringOrderAction;
use App\Enums\PaymentStatus;
use App\Enums\ProductionStatus;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();

    $this->ayam = RawMaterial::factory()->create([
        'current_stock' => '10000.00',
    ]);

    $this->menu = Menu::factory()->create([
        'selling_price' => '25000.00',
        'current_hpp' => '12000.00',
        'is_active' => true,
    ]);

    RecipeItem::factory()->create([
        'menu_id' => $this->menu->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
        'unit' => 'gram',
        'subtotal_cost' => '7600.00',
    ]);

    $this->customer = Customer::factory()->create([
        'credit_limit' => '10000000.00',
        'current_balance' => '0.00',
    ]);
});

describe('Catering Order Creation & Lifecycle', function (): void {
    it('membuat pesanan dengan 3 skema bayar menghasilkan ledger dan payment status yang benar', function (): void {
        $action = app(CreateCateringOrderAction::class);

        // 1. Skema KASBON PENUH (TEMPO)
        $orderTempo = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '11:00',
            'delivery_address' => 'Gedung Kesenian',
            'total_pax' => 10,
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 10]],
            'dp_amount' => '0.00',
            'deduct_stock_now' => false,
        ]);
        expect($orderTempo->order->payment_status)->toBe(PaymentStatus::UNPAID)
            ->and($orderTempo->remaining_balance)->toBe('250000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('250000.00');

        // 2. Skema DP (Sebagian)
        $orderDp = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-21',
            'delivery_time' => '12:00',
            'delivery_address' => 'Gedung Serbaguna',
            'total_pax' => 10,
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 10]],
            'dp_amount' => '100000.00',
            'deduct_stock_now' => false,
        ]);
        expect($orderDp->order->payment_status)->toBe(PaymentStatus::PARTIAL)
            ->and($orderDp->remaining_balance)->toBe('150000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('400000.00');

        // 3. Skema LUNAS (Full Payment)
        $orderLunas = $action->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-22',
            'delivery_time' => '13:00',
            'delivery_address' => 'Hotel Grand',
            'total_pax' => 10,
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 10]],
            'dp_amount' => '250000.00',
            'deduct_stock_now' => false,
        ]);
        expect($orderLunas->order->payment_status)->toBe(PaymentStatus::PAID)
            ->and($orderLunas->remaining_balance)->toBe('0.00')
            ->and($this->customer->fresh()->current_balance)->toBe('400000.00'); // Tidak bertambah karena lunas
    });

    it('mengurangi stok bahan baku hanya saat status produksi masuk ke PREPARING', function (): void {
        $createAction = app(CreateCateringOrderAction::class);
        $advanceAction = app(AdvanceProductionStatusAction::class);

        // Buat pesanan (status PENDING, deduct_stock_now = false)
        $catering = $createAction->execute($this->cashier, [
            'customer_id' => $this->customer->id,
            'event_date' => '2026-11-20',
            'delivery_time' => '11:00',
            'delivery_address' => 'Gedung Kesenian',
            'total_pax' => 10,
            'items' => [['menu_id' => $this->menu->id, 'quantity' => 10]],
            'deduct_stock_now' => false,
        ]);

        // Stok masih utuh (10.000 gram)
        expect($this->ayam->fresh()->current_stock)->toBe('10000.00');

        // Majukan ke PREPARING
        $advanceAction->execute($catering, ProductionStatus::PREPARING);

        // Stok baru berkurang (10 * 200 gram = 2.000 gram -> 8.000)
        expect($this->ayam->fresh()->current_stock)->toBe('8000.00');
    });
});
