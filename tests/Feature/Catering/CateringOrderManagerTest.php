<?php

declare(strict_types=1);

namespace Tests\Feature\Catering;

use App\Enums\PaymentStatus;
use App\Enums\ProductionStatus;
use App\Livewire\Catering\CateringOrderManager;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->cashier = User::factory()->cashier()->create();
    $this->kitchen = User::factory()->kitchen()->create();

    $this->customer = Customer::factory()->create([
        'name' => 'PT Karya Gemilang',
        'credit_limit' => '5000000.00',
        'current_balance' => '0.00',
    ]);

    $this->menu = Menu::factory()->create([
        'name' => 'Paket Nasi Timbel Komplit',
        'selling_price' => '30000.00',
        'current_hpp' => '15000.00',
        'is_active' => true,
    ]);

    $this->ayam = RawMaterial::factory()->create([
        'current_stock' => '10000.00',
    ]);

    RecipeItem::factory()->create([
        'menu_id' => $this->menu->id,
        'raw_material_id' => $this->ayam->id,
        'quantity_needed' => '200.0000',
    ]);
});

describe('CateringOrderManager Component & Authorization', function (): void {
    it('mengizinkan Owner, Kasir, dan Kitchen mengakses halaman katering', function (): void {
        $this->actingAs($this->owner)->get(route('catering.index'))->assertOk();
        $this->actingAs($this->cashier)->get(route('catering.index'))->assertOk();
        $this->actingAs($this->kitchen)->get(route('catering.index'))->assertOk();
    });

    it('mengarahkan tamu yang belum login ke halaman masuk', function (): void {
        $this->get(route('catering.index'))->assertRedirect(route('login'));
    });

    it('memungkinkan kasir membuat pesanan katering baru skema tempo/kasbon', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CateringOrderManager::class)
            ->set('customerId', $this->customer->id)
            ->set('eventDate', '2026-11-25')
            ->set('deliveryTime', '11:00')
            ->set('deliveryAddress', 'Gedung Menara Batavia Lt. 10')
            ->set('totalPax', 20)
            ->set('paymentScheme', 'TEMPO')
            ->set('paymentMethod', 'TRANSFER')
            ->set('items', [
                ['menu_id' => $this->menu->id, 'quantity' => 20, 'notes' => 'Tanpa lalapan'],
            ])
            ->call('saveOrder')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        $catering = CateringOrder::query()->first();
        expect($catering)->not->toBeNull()
            ->and($catering->customer_id)->toBe($this->customer->id)
            ->and($catering->total_pax)->toBe('20.00')
            ->and($catering->remaining_balance)->toBe('600000.00')
            ->and($catering->order->payment_status)->toBe(PaymentStatus::UNPAID);

        // Saldo piutang bertambah
        expect($this->customer->fresh()->current_balance)->toBe('600000.00');
    });

    it('memungkinkan kasir membuat pesanan katering skema DP', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CateringOrderManager::class)
            ->set('customerId', $this->customer->id)
            ->set('eventDate', '2026-11-25')
            ->set('deliveryTime', '11:00')
            ->set('deliveryAddress', 'Jl. Merdeka Barat')
            ->set('totalPax', 10)
            ->set('paymentScheme', 'DP')
            ->set('dpAmount', '100000.00')
            ->set('paymentMethod', 'TRANSFER')
            ->set('items', [
                ['menu_id' => $this->menu->id, 'quantity' => 10, 'notes' => ''],
            ])
            ->call('saveOrder')
            ->assertHasNoErrors();

        $catering = CateringOrder::query()->first();
        expect($catering)->not->toBeNull()
            ->and($catering->remaining_balance)->toBe('200000.00')
            ->and($catering->dp_amount)->toBe('100000.00')
            ->and($catering->order->payment_status)->toBe(PaymentStatus::PARTIAL);

        expect($this->customer->fresh()->current_balance)->toBe('200000.00');
    });

    it('menolak kitchen membuat pesanan katering baru (403)', function (): void {
        Livewire::actingAs($this->kitchen)
            ->test(CateringOrderManager::class)
            ->set('customerId', $this->customer->id)
            ->set('eventDate', '2026-11-25')
            ->set('deliveryTime', '11:00')
            ->set('deliveryAddress', 'Jl. Thamrin')
            ->set('totalPax', 10)
            ->set('items', [
                ['menu_id' => $this->menu->id, 'quantity' => 10, 'notes' => ''],
            ])
            ->call('saveOrder')
            ->assertForbidden();
    });

    it('memungkinkan kitchen memajukan status produksi pesanan katering', function (): void {
        $order = Order::factory()->catering()->create(['final_amount' => '300000.00']);
        $catering = CateringOrder::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $this->customer->id,
            'production_status' => ProductionStatus::PENDING,
        ]);

        Livewire::actingAs($this->kitchen)
            ->test(CateringOrderManager::class)
            ->call('advanceStatus', $catering->id)
            ->assertDispatched('notify');

        expect($catering->fresh()->production_status)->toBe(ProductionStatus::PREPARING);
    });
});
