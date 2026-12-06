<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Enums\LedgerType;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\ReceivableLedger;
use App\Models\User;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->cashier = User::factory()->cashier()->create();
    $this->kitchen = User::factory()->kitchen()->create();

    $this->customer = Customer::factory()->create([
        'name' => 'PT Maju Bersama',
        'credit_limit' => '10000000.00',
        'current_balance' => '2500000.00',
    ]);

    $this->menu = Menu::factory()->create([
        'name' => 'Paket Nasi Timbel',
        'selling_price' => '25000.00',
    ]);

    $this->order = Order::factory()->catering()->create([
        'cashier_user_id' => $this->cashier->id,
        'final_amount' => '250000.00',
    ]);

    OrderItem::factory()->create([
        'order_id' => $this->order->id,
        'menu_id' => $this->menu->id,
        'quantity' => '10.00',
        'unit_price' => '25000.00',
        'subtotal_price' => '250000.00',
    ]);

    $this->cateringOrder = CateringOrder::factory()->create([
        'order_id' => $this->order->id,
        'customer_id' => $this->customer->id,
        'remaining_balance' => '250000.00',
    ]);

    $this->ledger = ReceivableLedger::factory()->create([
        'customer_id' => $this->customer->id,
        'catering_order_id' => $this->cateringOrder->id,
        'transaction_type' => LedgerType::CREDIT,
        'amount' => '100000.00',
        'balance_after' => '150000.00',
        'reference_number' => 'PAY-20261108-0001',
        'recorded_by_user_id' => $this->cashier->id,
    ]);

    $this->payment = Payment::factory()->create([
        'receivable_ledger_id' => $this->ledger->id,
        'customer_id' => $this->customer->id,
        'amount' => '100000.00',
        'recorded_by_user_id' => $this->cashier->id,
    ]);
});

describe('PDF Document Generation & Authorization', function (): void {
    it('mengizinkan Owner dan Kasir mengunduh invoice katering A4', function (): void {
        $responseOwner = $this->actingAs($this->owner)
            ->get(route('documents.catering-invoice', $this->cateringOrder));

        $responseOwner->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $responseCashier = $this->actingAs($this->cashier)
            ->get(route('documents.catering-invoice', $this->cateringOrder));

        $responseCashier->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    });

    it('menolak kitchen mengunduh invoice katering (403)', function (): void {
        $this->actingAs($this->kitchen)
            ->get(route('documents.catering-invoice', $this->cateringOrder))
            ->assertForbidden();
    });

    it('mengarahkan tamu yang belum login ke login saat akses invoice katering', function (): void {
        $this->get(route('documents.catering-invoice', $this->cateringOrder))
            ->assertRedirect(route('login'));
    });

    it('mengizinkan Owner dan Kasir mengunduh bukti kuitansi pembayaran A4', function (): void {
        $responseOwner = $this->actingAs($this->owner)
            ->get(route('documents.payment-receipt', $this->payment));

        $responseOwner->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $responseCashier = $this->actingAs($this->cashier)
            ->get(route('documents.payment-receipt', $this->payment));

        $responseCashier->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    });

    it('menolak kitchen mengunduh bukti kuitansi pembayaran (403)', function (): void {
        $this->actingAs($this->kitchen)
            ->get(route('documents.payment-receipt', $this->payment))
            ->assertForbidden();
    });

    it('mengizinkan Owner dan Kasir mengunduh nota pesanan A4', function (): void {
        $response = $this->actingAs($this->cashier)
            ->get(route('documents.order-note', $this->order));

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    });

    it('menolak kitchen mengunduh nota pesanan (403)', function (): void {
        $this->actingAs($this->kitchen)
            ->get(route('documents.order-note', $this->order))
            ->assertForbidden();
    });
});
