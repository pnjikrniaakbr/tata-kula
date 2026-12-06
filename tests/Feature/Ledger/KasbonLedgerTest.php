<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Actions\Ledger\CreateKasbonEntryAction;
use App\Actions\Ledger\RecordPaymentAction;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();
    $this->customer = Customer::factory()->create([
        'credit_limit' => '5000000.00',
        'current_balance' => '0.00',
    ]);
});

describe('Kasbon Ledger Running Balance', function (): void {
    it('menghitung saldo berjalan debit/kredit secara akurat sesuai contoh DESIGN §3.3', function (): void {
        // Contoh DESIGN §3.3: +2.500.000 − 1.000.000 + 3.750.000 − 1.000.000 = 4.250.000
        // Karena credit_limit awal 5.000.000, ubah ke 10.000.000 agar muat transaksi
        $this->customer->update(['credit_limit' => '10000000.00']);

        $createKasbon = app(CreateKasbonEntryAction::class);
        $recordPayment = app(RecordPaymentAction::class);

        // 1. Tagihan 1: DEBIT 2.500.000 -> saldo 2.500.000
        $entry1 = $createKasbon->execute($this->cashier, $this->customer, [
            'amount' => '2500000.00',
            'reference_number' => 'INV-KTR-20261108-0001',
            'notes' => 'Pesanan katering 1',
        ]);
        expect($entry1->balance_after)->toBe('2500000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('2500000.00');

        // 2. Pembayaran 1: KREDIT 1.000.000 -> saldo 1.500.000
        $pay1 = $recordPayment->execute($this->cashier, $this->customer, [
            'amount' => '1000000.00',
            'notes' => 'Pembayaran angsuran 1',
        ]);
        expect($pay1->receivableLedger->balance_after)->toBe('1500000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('1500000.00');

        // 3. Tagihan 2: DEBIT 3.750.000 -> saldo 5.250.000
        $entry2 = $createKasbon->execute($this->cashier, $this->customer, [
            'amount' => '3750000.00',
            'reference_number' => 'INV-KTR-20261108-0002',
            'notes' => 'Pesanan katering 2',
        ]);
        expect($entry2->balance_after)->toBe('5250000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('5250000.00');

        // 4. Pembayaran 2: KREDIT 1.000.000 -> saldo 4.250.000
        $pay2 = $recordPayment->execute($this->cashier, $this->customer, [
            'amount' => '1000000.00',
            'notes' => 'Pembayaran angsuran 2',
        ]);
        expect($pay2->receivableLedger->balance_after)->toBe('4250000.00')
            ->and($this->customer->fresh()->current_balance)->toBe('4250000.00');
    });

    it('menolak pencatatan kasbon jika plafon limit kredit terlampaui', function (): void {
        $createKasbon = app(CreateKasbonEntryAction::class);

        // Limit kredit 5.000.000, tagihan 5.000.001
        expect(fn () => $createKasbon->execute($this->cashier, $this->customer, [
            'amount' => '5000001.00',
            'reference_number' => 'INV-KTR-20261108-0003',
        ]))->toThrow(ValidationException::class);

        expect($this->customer->fresh()->current_balance)->toBe('0.00');
    });
});
