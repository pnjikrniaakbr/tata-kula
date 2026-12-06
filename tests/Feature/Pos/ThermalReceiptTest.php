<?php

declare(strict_types=1);

namespace Tests\Feature\Pos;

use App\Enums\PaymentMethod;
use App\Livewire\Pos\ThermalReceiptModal;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create(['name' => 'Panji Kasir']);
    $this->otherCashier = User::factory()->cashier()->create(['name' => 'Budi Kasir']);
    $this->owner = User::factory()->owner()->create(['name' => 'Pak Elan']);
    $this->kitchen = User::factory()->kitchen()->create(['name' => 'Chef Dapur']);

    $this->menuAyam = Menu::factory()->create([
        'name' => 'Ayam Goreng Lengkuas',
        'selling_price' => '16000.00',
    ]);
    $this->menuNasi = Menu::factory()->create([
        'name' => 'Nasi Putih Pulen',
        'selling_price' => '5000.00',
    ]);

    $this->order = Order::factory()->create([
        'invoice_number' => 'TRX-20261108-0042',
        'cashier_user_id' => $this->cashier->id,
        'payment_method' => PaymentMethod::CASH,
        'subtotal' => '37000.00',
        'discount_amount' => '2000.00',
        'final_amount' => '35000.00',
        'amount_paid' => '50000.00',
        'change_due' => '15000.00',
    ]);

    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'menu_id' => $this->menuAyam->id,
        'quantity' => '2.00',
        'unit_price' => '16000.00',
        'subtotal_price' => '32000.00',
        'notes' => 'Sambal banyak',
    ]);

    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'menu_id' => $this->menuNasi->id,
        'quantity' => '1.00',
        'unit_price' => '5000.00',
        'subtotal_price' => '5000.00',
        'notes' => null,
    ]);
});

describe('ThermalReceiptModal', function (): void {
    it('merender nota lengkap dengan nomor invoice, item, total, tunai, dan kembalian', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertSet('orderId', $this->order->id)
            ->assertDispatched('receipt-ready')
            ->assertSee('#TRX-20261108-0042')
            ->assertSee('Panji Kasir')
            ->assertSee('2x Ayam Goreng Lengkuas')
            ->assertSee('32.000')
            ->assertSee('Sambal banyak')
            ->assertSee('1x Nasi Putih Pulen')
            ->assertSee('5.000')
            ->assertSee('37.000') // Subtotal
            ->assertSee('2.000')  // Diskon
            ->assertSee('35.000') // Total akhir
            ->assertSee('50.000') // Tunai
            ->assertSee('15.000') // Kembalian
            ->assertSee(config('tatakula.business.name'));
    });

    it('dapat dibuka oleh owner walau pesanan dibuat oleh kasir lain', function (): void {
        Livewire::actingAs($this->owner)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertSet('orderId', $this->order->id)
            ->assertSee('#TRX-20261108-0042')
            ->assertSee('35.000');
    });

    it('menolak kasir lain saat mencoba membuka pesanan yang bukan miliknya', function (): void {
        Livewire::actingAs($this->otherCashier)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertForbidden();
    });

    it('menolak peran dapur membuka struk karena tidak memiliki izin process-sales', function (): void {
        Livewire::actingAs($this->kitchen)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertForbidden();
    });

    it('menolak tamu yang belum login', function (): void {
        Livewire::test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertForbidden();
    });

    it('merespons event order-finalized untuk membuka struk otomatis', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(ThermalReceiptModal::class)
            ->dispatch('order-finalized', orderId: $this->order->id)
            ->assertSet('orderId', $this->order->id)
            ->assertDispatched('receipt-ready')
            ->assertSee('#TRX-20261108-0042');
    });

    it('mengosongkan state saat struk ditutup', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id)
            ->assertSet('orderId', $this->order->id)
            ->call('close')
            ->assertSet('orderId', null)
            ->assertDontSee('#TRX-20261108-0042');
    });

    it('membaca konfigurasi lebar kertas bawaan', function (): void {
        config(['tatakula.receipt_width_mm' => 80]);

        $component = Livewire::actingAs($this->cashier)
            ->test(ThermalReceiptModal::class)
            ->call('open', $this->order->id);

        expect($component->instance()->defaultWidth())->toBe(80);
    });
});
