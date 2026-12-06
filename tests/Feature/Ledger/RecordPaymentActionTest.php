<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Actions\Ledger\RecordPaymentAction;
use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ReceivableStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();
    $this->customer = Customer::factory()->create([
        'credit_limit' => '10000000.00',
        'current_balance' => '0.00',
    ]);
});

describe('RecordPaymentAction', function (): void {
    it('berhasil mencatat pembayaran angsuran kasbon dan merekonsiliasi sisa tagihan pesanan', function (): void {
        $this->customer->update(['current_balance' => '2000000.00']);

        $order = Order::factory()->catering()->create([
            'final_amount' => '2000000.00',
            'amount_paid' => '0.00',
            'payment_status' => PaymentStatus::UNPAID,
        ]);

        $cateringOrder = CateringOrder::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '2000000.00',
            'dp_amount' => '0.00',
        ]);

        $action = app(RecordPaymentAction::class);

        $payment = $action->execute($this->cashier, $this->customer, [
            'amount' => '800000.00',
            'payment_method' => PaymentMethod::TRANSFER,
            'catering_order_id' => $cateringOrder->id,
            'notes' => 'Cicilan pertama katering',
        ]);

        expect($payment)->toBeInstanceOf(Payment::class)
            ->and($payment->amount)->toBe('800000.00')
            ->and($payment->payment_method)->toBe(PaymentMethod::TRANSFER)
            ->and($payment->recorded_by_user_id)->toBe($this->cashier->id);

        // Verifikasi pengurangan saldo berjalan customer
        expect($this->customer->fresh()->current_balance)->toBe('1200000.00');

        // Verifikasi mutasi kredit pada buku besar
        $ledger = $payment->receivableLedger;
        expect($ledger)->not->toBeNull()
            ->and($ledger->transaction_type)->toBe(LedgerType::CREDIT)
            ->and($ledger->amount)->toBe('800000.00')
            ->and($ledger->balance_after)->toBe('1200000.00')
            ->and($ledger->reference_number)->toStartWith('PAY-');

        // Verifikasi rekonsiliasi order & catering_order
        $cateringFresh = $cateringOrder->fresh();
        $orderFresh = $order->fresh();

        expect($cateringFresh->remaining_balance)->toBe('1200000.00')
            ->and($orderFresh->amount_paid)->toBe('800000.00')
            ->and($orderFresh->payment_status)->toBe(PaymentStatus::PARTIAL);
    });

    it('berhasil melunasi sisa tagihan pesanan katering hingga lunas penuh (PAID)', function (): void {
        $this->customer->update(['current_balance' => '500000.00']);

        $order = Order::factory()->catering()->create([
            'final_amount' => '1000000.00',
            'amount_paid' => '500000.00',
            'payment_status' => PaymentStatus::PARTIAL,
        ]);

        $cateringOrder = CateringOrder::factory()->create([
            'order_id' => $order->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '500000.00',
            'dp_amount' => '500000.00',
        ]);

        $action = app(RecordPaymentAction::class);

        $action->execute($this->cashier, $this->customer, [
            'amount' => '500000.00',
            'catering_order_id' => $cateringOrder->id,
            'notes' => 'Pelunasan sisa tagihan katering',
        ]);

        $cateringFresh = $cateringOrder->fresh();
        $orderFresh = $order->fresh();

        expect($this->customer->fresh()->current_balance)->toBe('0.00')
            ->and($cateringFresh->remaining_balance)->toBe('0.00')
            ->and($cateringFresh->receivableStatus())->toBe(ReceivableStatus::PAID)
            ->and($orderFresh->amount_paid)->toBe('1000000.00')
            ->and($orderFresh->payment_status)->toBe(PaymentStatus::PAID);
    });

    it('mengalokasikan pembayaran secara FIFO lintas pesanan katering yang terbuka', function (): void {
        $this->customer->update(['current_balance' => '2500000.00']);

        // Pesanan 1: Jatuh tempo lebih awal (15 Nov)
        $order1 = Order::factory()->catering()->create([
            'final_amount' => '1000000.00',
            'amount_paid' => '0.00',
            'payment_status' => PaymentStatus::UNPAID,
        ]);
        $catering1 = CateringOrder::factory()->create([
            'order_id' => $order1->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '1000000.00',
            'due_date' => '2026-11-15',
        ]);

        // Pesanan 2: Jatuh tempo lebih lambat (20 Nov)
        $order2 = Order::factory()->catering()->create([
            'final_amount' => '1500000.00',
            'amount_paid' => '0.00',
            'payment_status' => PaymentStatus::UNPAID,
        ]);
        $catering2 = CateringOrder::factory()->create([
            'order_id' => $order2->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '1500000.00',
            'due_date' => '2026-11-20',
        ]);

        $action = app(RecordPaymentAction::class);

        // Pelanggan membayar 1.800.000 tanpa menentukan catering_order_id
        $action->execute($this->cashier, $this->customer, [
            'amount' => '1800000.00',
            'notes' => 'Pembayaran kasbon umum via transfer',
        ]);

        expect($this->customer->fresh()->current_balance)->toBe('700000.00');

        // Pesanan 1 harus lunas penuh (1.000.000)
        expect($catering1->fresh()->remaining_balance)->toBe('0.00')
            ->and($order1->fresh()->payment_status)->toBe(PaymentStatus::PAID)
            ->and($order1->fresh()->amount_paid)->toBe('1000000.00');

        // Pesanan 2 teralokasi sisanya (800.000), sisa 700.000
        expect($catering2->fresh()->remaining_balance)->toBe('700000.00')
            ->and($order2->fresh()->payment_status)->toBe(PaymentStatus::PARTIAL)
            ->and($order2->fresh()->amount_paid)->toBe('800000.00');
    });

    it('menolak nominal pembayaran jika nol atau bernilai negatif', function (): void {
        $action = app(RecordPaymentAction::class);

        expect(fn () => $action->execute($this->cashier, $this->customer, [
            'amount' => '0.00',
        ]))->toThrow(ValidationException::class);

        expect(fn () => $action->execute($this->cashier, $this->customer, [
            'amount' => '-50000.00',
        ]))->toThrow(ValidationException::class);
    });

    it('menolak nominal pembayaran jika melebihi total saldo berjalan pelanggan (overpay)', function (): void {
        $this->customer->update(['current_balance' => '500000.00']);

        $action = app(RecordPaymentAction::class);

        expect(fn () => $action->execute($this->cashier, $this->customer, [
            'amount' => '600000.00',
        ]))->toThrow(ValidationException::class);
    });

    it('menolak nominal pembayaran jika melebihi sisa tagihan pesanan katering spesifik', function (): void {
        $this->customer->update(['current_balance' => '1000000.00']);

        $cateringOrder = CateringOrder::factory()->create([
            'customer_id' => $this->customer->id,
            'remaining_balance' => '300000.00',
        ]);

        $action = app(RecordPaymentAction::class);

        expect(fn () => $action->execute($this->cashier, $this->customer, [
            'amount' => '400000.00',
            'catering_order_id' => $cateringOrder->id,
        ]))->toThrow(ValidationException::class);
    });
});
