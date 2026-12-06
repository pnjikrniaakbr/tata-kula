<?php

declare(strict_types=1);

namespace Tests\Feature\Pos;

use App\Actions\Pos\FinalizeOrderTransactionAction;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();

    $this->menuAyam = Menu::factory()->create([
        'name' => 'Ayam Goreng Lengkuas',
        'selling_price' => '16000.00',
        'current_hpp' => '8937.50',
        'is_active' => true,
    ]);
    $this->menuNasi = Menu::factory()->create([
        'name' => 'Nasi Putih Pulen',
        'selling_price' => '5000.00',
        'current_hpp' => '2145.00',
        'is_active' => true,
    ]);
});

describe('finalize order transaction action', function (): void {
    it('creates order with sequential TRX number, snapshots prices and hpp, and calculates change', function (): void {
        $action = resolve(FinalizeOrderTransactionAction::class);

        $order = $action->execute($this->cashier, [
            'order_type' => OrderType::DINE_IN,
            'items' => [
                ['menu_id' => $this->menuAyam->id, 'quantity' => '2', 'notes' => 'Paha'],
                ['menu_id' => $this->menuNasi->id, 'quantity' => '3'],
            ],
            'discount_amount' => '2000.00',
            'payment_method' => PaymentMethod::CASH,
            'amount_paid' => '50000.00',
            'notes' => 'Meja 5',
        ]);

        // Subtotal: (2 * 16000) + (3 * 5000) = 32000 + 15000 = 47000.00
        // Diskon: 2000.00 -> Final: 45000.00
        // Bayar: 50000.00 -> Kembalian: 5000.00
        expect($order)->toBeInstanceOf(Order::class)
            ->and($order->invoice_number)->toMatch('/^TRX-\d{8}-0001$/')
            ->and($order->order_type)->toBe(OrderType::DINE_IN)
            ->and($order->status)->toBe(OrderStatus::COMPLETED)
            ->and($order->payment_status)->toBe(PaymentStatus::PAID)
            ->and($order->payment_method)->toBe(PaymentMethod::CASH)
            ->and($order->subtotal)->toBe('47000.00')
            ->and($order->discount_amount)->toBe('2000.00')
            ->and($order->final_amount)->toBe('45000.00')
            ->and($order->amount_paid)->toBe('50000.00')
            ->and($order->change_due)->toBe('5000.00')
            ->and($order->cashier_user_id)->toBe($this->cashier->id)
            ->and($order->items)->toHaveCount(2);

        $itemAyam = $order->items->firstWhere('menu_id', $this->menuAyam->id);
        expect($itemAyam)->not->toBeNull()
            ->and($itemAyam->quantity)->toBe('2.00')
            ->and($itemAyam->unit_price)->toBe('16000.00')
            ->and($itemAyam->unit_hpp)->toBe('8937.50')
            ->and($itemAyam->subtotal_price)->toBe('32000.00')
            ->and($itemAyam->notes)->toBe('Paha');
    });

    it('rejects cash payment if amount paid is less than final amount and rolls back', function (): void {
        $action = resolve(FinalizeOrderTransactionAction::class);

        expect(fn () => $action->execute($this->cashier, [
            'order_type' => OrderType::TAKEAWAY,
            'items' => [
                ['menu_id' => $this->menuAyam->id, 'quantity' => '1'],
            ],
            'payment_method' => PaymentMethod::CASH,
            'amount_paid' => '10000.00', // tagihan 16000.00
        ]))->toThrow(ValidationException::class);

        expect(Order::query()->count())->toBe(0);
    });

    it('rejects discount that exceeds subtotal', function (): void {
        $action = resolve(FinalizeOrderTransactionAction::class);

        expect(fn () => $action->execute($this->cashier, [
            'order_type' => OrderType::DINE_IN,
            'items' => [
                ['menu_id' => $this->menuAyam->id, 'quantity' => '1'],
            ],
            'discount_amount' => '25000.00',
            'payment_method' => PaymentMethod::CASH,
            'amount_paid' => '20000.00',
        ]))->toThrow(ValidationException::class);
    });

    it('rejects inactive menu and empty items', function (): void {
        $inactive = Menu::factory()->inactive()->create();
        $action = resolve(FinalizeOrderTransactionAction::class);

        expect(fn () => $action->execute($this->cashier, [
            'order_type' => OrderType::DINE_IN,
            'items' => [
                ['menu_id' => $inactive->id, 'quantity' => '1'],
            ],
            'payment_method' => PaymentMethod::CASH,
            'amount_paid' => '20000.00',
        ]))->toThrow(ValidationException::class);

        expect(fn () => $action->execute($this->cashier, [
            'order_type' => OrderType::DINE_IN,
            'items' => [],
            'payment_method' => PaymentMethod::CASH,
            'amount_paid' => '0.00',
        ]))->toThrow(ValidationException::class);
    });

    it('sets change_due to zero and accepts exact amount for non-cash payment', function (): void {
        $action = resolve(FinalizeOrderTransactionAction::class);

        $order = $action->execute($this->cashier, [
            'order_type' => OrderType::DINE_IN,
            'items' => [
                ['menu_id' => $this->menuNasi->id, 'quantity' => '2'],
            ],
            'payment_method' => PaymentMethod::QRIS,
            'amount_paid' => '10000.00',
        ]);

        expect($order->payment_method)->toBe(PaymentMethod::QRIS)
            ->and($order->final_amount)->toBe('10000.00')
            ->and($order->amount_paid)->toBe('10000.00')
            ->and($order->change_due)->toBe('0.00');
    });
});
