<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Enums\ReceivableStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\ReceivableLedger;
use App\Models\User;
use RuntimeException;

describe('ReceivableStatus & CateringOrder Accessor', function (): void {
    it('mengembalikan PAID jika sisa tagihan nol atau lunas', function (): void {
        $order = CateringOrder::factory()->paid()->create();

        expect($order->receivableStatus())->toBe(ReceivableStatus::PAID);
    });

    it('mengembalikan OVERDUE jika jatuh tempo terlewati dan sisa tagihan belum lunas', function (): void {
        $order = CateringOrder::factory()->overdue()->create();

        expect($order->receivableStatus())->toBe(ReceivableStatus::OVERDUE);
    });

    it('mengembalikan PARTIAL jika ada uang muka dan sisa tagihan belum lunas sebelum jatuh tempo', function (): void {
        $order = CateringOrder::factory()->partial()->create();

        expect($order->receivableStatus())->toBe(ReceivableStatus::PARTIAL);
    });

    it('mengembalikan UNPAID jika belum ada pembayaran sama sekali sebelum jatuh tempo', function (): void {
        $order = CateringOrder::factory()->unpaid()->create();

        expect($order->receivableStatus())->toBe(ReceivableStatus::UNPAID);
    });
});

describe('ReceivableLedger Append-Only Protection', function (): void {
    it('menolak perubahan data (update) pada buku besar piutang', function (): void {
        $ledger = ReceivableLedger::factory()->create([
            'amount' => '1000000.00',
        ]);

        expect(fn () => $ledger->update(['amount' => '2000000.00']))
            ->toThrow(RuntimeException::class, 'ReceivableLedger bersifat append-only dan tidak boleh diubah.');
    });

    it('menolak penghapusan data (delete) pada buku besar piutang', function (): void {
        $ledger = ReceivableLedger::factory()->create();

        expect(fn () => $ledger->delete())
            ->toThrow(RuntimeException::class, 'ReceivableLedger bersifat append-only dan tidak boleh dihapus.');
    });
});

describe('Relasi Model Modul Piutang & Katering', function (): void {
    it('menghubungkan Customer dengan katering, mutasi ledger, dan pembayaran', function (): void {
        $customer = Customer::factory()->create();
        $user = User::factory()->cashier()->create();

        $cateringOrder = CateringOrder::factory()->create(['customer_id' => $customer->id]);
        $ledger = ReceivableLedger::factory()->create([
            'customer_id' => $customer->id,
            'catering_order_id' => $cateringOrder->id,
            'recorded_by_user_id' => $user->id,
        ]);
        $payment = Payment::factory()->create([
            'customer_id' => $customer->id,
            'receivable_ledger_id' => $ledger->id,
            'recorded_by_user_id' => $user->id,
        ]);

        expect($customer->cateringOrders)->toHaveCount(1)
            ->and($customer->cateringOrders->first()->id)->toBe($cateringOrder->id)
            ->and($customer->ledgerEntries)->toHaveCount(1)
            ->and($customer->ledgerEntries->first()->id)->toBe($ledger->id)
            ->and($customer->payments)->toHaveCount(1)
            ->and($customer->payments->first()->id)->toBe($payment->id);
    });

    it('menghubungkan Order ke CateringOrder via cateringOrder()', function (): void {
        $cateringOrder = CateringOrder::factory()->create();
        $order = $cateringOrder->order;

        expect($order->cateringOrder)->not->toBeNull()
            ->and($order->cateringOrder->id)->toBe($cateringOrder->id);
    });

    it('menghubungkan User ke ledgerEntries dan payments', function (): void {
        $user = User::factory()->cashier()->create();
        $ledger = ReceivableLedger::factory()->create(['recorded_by_user_id' => $user->id]);
        $payment = Payment::factory()->create(['recorded_by_user_id' => $user->id]);

        expect($user->ledgerEntries)->toHaveCount(1)
            ->and($user->ledgerEntries->first()->id)->toBe($ledger->id)
            ->and($user->payments)->toHaveCount(1)
            ->and($user->payments->first()->id)->toBe($payment->id);
    });
});
