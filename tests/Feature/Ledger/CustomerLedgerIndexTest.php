<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Livewire\Ledger\CustomerLedgerIndex;
use App\Livewire\Ledger\PaymentInstallmentModal;
use App\Models\Customer;
use App\Models\ReceivableLedger;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->owner = User::factory()->owner()->create();
    $this->cashier = User::factory()->cashier()->create();
    $this->kitchen = User::factory()->kitchen()->create();

    $this->customer = Customer::factory()->create([
        'name' => 'PT Maju Bersama',
        'credit_limit' => '10000000.00',
        'current_balance' => '2500000.00',
    ]);
});

describe('CustomerLedgerIndex Component & Authorization', function (): void {
    it('mengizinkan Owner dan Kasir mengakses buku besar piutang', function (): void {
        $this->actingAs($this->owner)->get(route('ledger.index'))->assertOk();
        $this->actingAs($this->cashier)->get(route('ledger.index'))->assertOk();
    });

    it('menolak akses kitchen ke buku besar piutang (403)', function (): void {
        $this->actingAs($this->kitchen)->get(route('ledger.index'))->assertForbidden();
    });

    it('mengarahkan tamu yang belum login ke halaman login', function (): void {
        $this->get(route('ledger.index'))->assertRedirect(route('login'));
    });

    it('memungkinkan owner mengubah plafon limit kredit pelanggan', function (): void {
        Livewire::actingAs($this->owner)
            ->test(CustomerLedgerIndex::class)
            ->set('selectedCustomerId', $this->customer->id)
            ->set('newCreditLimit', '15000000.00')
            ->call('saveCreditLimit')
            ->assertHasNoErrors()
            ->assertDispatched('notify');

        expect($this->customer->fresh()->credit_limit)->toBe('15000000.00');
    });

    it('menolak kasir mengubah plafon limit kredit pelanggan (403)', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->set('selectedCustomerId', $this->customer->id)
            ->set('newCreditLimit', '20000000.00')
            ->call('saveCreditLimit')
            ->assertForbidden();

        expect($this->customer->fresh()->credit_limit)->toBe('10000000.00');
    });

    it('memungkinkan kasir mencatat pembayaran piutang via PaymentInstallmentModal', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(PaymentInstallmentModal::class)
            ->call('open', $this->customer->id)
            ->set('amount', '1000000.00')
            ->set('paymentMethod', PaymentMethod::TRANSFER->value)
            ->set('notes', 'Transfer Bank Mandiri')
            ->call('savePayment')
            ->assertHasNoErrors()
            ->assertDispatched('payment-recorded');

        expect($this->customer->fresh()->current_balance)->toBe('1500000.00');
    });

    it('memulai dengan state unselected dan menampilkan ringkasan piutang keseluruhan serta mutasi terbaru', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->assertSet('selectedCustomerId', null)
            ->assertSeeHtml('data-test="overall-summary-card"')
            ->assertSee('Ringkasan Piutang Keseluruhan')
            ->assertSee('Total Piutang Berjalan')
            ->assertSee('Total Plafon Kredit')
            ->assertSee('Sisa Plafon Keseluruhan')
            ->assertSeeHtml('data-test="all-mutations-card"')
            ->assertSee('Mutasi Kasbon Terbaru (Semua Pelanggan)')
            ->assertDontSeeHtml('data-test="close-selection-btn"');
    });

    it('dapat memilih pelanggan dan tombol Tutup Pilihan mengembalikan ke ringkasan', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->assertSet('selectedCustomerId', null)
            ->call('selectCustomer', $this->customer->id)
            ->assertSet('selectedCustomerId', $this->customer->id)
            ->assertSeeHtml('data-test="close-selection-btn"')
            ->assertSee($this->customer->name)
            ->assertDontSeeHtml('data-test="overall-summary-card"')
            ->call('clearSelectedCustomer')
            ->assertSet('selectedCustomerId', null)
            ->assertSeeHtml('data-test="overall-summary-card"')
            ->assertDontSeeHtml('data-test="close-selection-btn"');
    });

    it('dapat memilih pelanggan dan membuka detail mutasi dari tabel mutasi terbaru saat unselected', function (): void {
        $entry = ReceivableLedger::factory()->create([
            'customer_id' => $this->customer->id,
            'transaction_type' => LedgerType::DEBIT,
            'amount' => '500000.00',
            'balance_after' => '3000000.00',
            'reference_number' => 'KSB-20261129-0001',
            'notes' => 'Kasbon makan siang kantor',
            'recorded_by_user_id' => $this->cashier->id,
        ]);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->assertSet('selectedCustomerId', null)
            ->assertSee('KSB-20261129-0001')
            ->call('openDetail', $entry->id)
            ->assertSet('detailEntryId', $entry->id)
            ->assertSee('Detail Mutasi')
            ->call('selectCustomer', $entry->customer_id)
            ->assertSet('selectedCustomerId', $this->customer->id)
            ->assertSeeHtml('data-test="close-selection-btn"');
    });
});
