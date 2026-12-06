<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Enums\LedgerType;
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
});

describe('Filter dan status lunas', function (): void {
    it('menghitung dan menyaring debitur belum lunas dan lunas', function (): void {
        Customer::factory()->create(['name' => 'Budi Berutang', 'current_balance' => '150000.00']);
        Customer::factory()->create(['name' => 'Sari Lunas', 'current_balance' => '0.00']);

        $component = Livewire::actingAs($this->cashier)->test(CustomerLedgerIndex::class);

        expect($component->instance()->statusCounts)->toBe(['all' => 2, 'unpaid' => 1, 'paid' => 1]);

        $component->call('setFilter', 'unpaid');
        expect($component->instance()->customers->pluck('name')->all())->toBe(['Budi Berutang']);

        $component->call('setFilter', 'paid');
        expect($component->instance()->customers->pluck('name')->all())->toBe(['Sari Lunas']);

        $component->call('setFilter', 'bukan-filter')->assertSet('filter', 'all');
    });

    it('menampilkan penanda LUNAS atau BELUM LUNAS pada pelanggan terpilih', function (): void {
        $customer = Customer::factory()->create(['current_balance' => '0.00']);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->assertSeeHtml('data-test="status-paid"')
            ->assertSeeHtml('disabled');

        $customer->update(['current_balance' => '50000.00']);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->assertSeeHtml('data-test="status-unpaid"');
    });
});

describe('Tambah pelanggan', function (): void {
    it('mendaftarkan pelanggan baru dan langsung memilihnya', function (): void {
        $component = Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->set('customerName', 'Warung Bu Tini')
            ->set('customerPhone', '08123456789')
            ->call('saveCustomer')
            ->assertHasNoErrors()
            ->assertDispatched('tatakula-saved');

        $customer = Customer::query()->where('name', 'Warung Bu Tini')->firstOrFail();

        expect($customer->code)->toStartWith('CST-')
            ->and($customer->current_balance)->toBe('0.00')
            ->and($customer->credit_limit)->toBe('500000.00');

        $component->assertSet('selectedCustomerId', $customer->id);
    });

    it('menolak nama kosong dan hanya owner yang menentukan plafon awal', function (): void {
        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->set('customerName', '')
            ->call('saveCustomer')
            ->assertHasErrors(['customerName' => 'required']);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->set('customerName', 'Kasir Coba Plafon')
            ->set('customerPhone', '0811')
            ->set('customerCreditLimit', '99000000')
            ->call('saveCustomer');

        Livewire::actingAs($this->owner)
            ->test(CustomerLedgerIndex::class)
            ->set('customerName', 'Owner Atur Plafon')
            ->set('customerPhone', '0812')
            ->set('customerCreditLimit', '2000000')
            ->call('saveCustomer');

        expect(Customer::query()->where('name', 'Kasir Coba Plafon')->value('credit_limit'))->toBe('500000.00')
            ->and(Customer::query()->where('name', 'Owner Atur Plafon')->value('credit_limit'))->toBe('2000000.00');
    });

    it('menolak kitchen menambah pelanggan', function (): void {
        Livewire::actingAs($this->kitchen)->test(CustomerLedgerIndex::class)->assertForbidden();
    });
});

describe('Catat kasbon manual', function (): void {
    it('menambah saldo dan menulis jurnal DEBIT dengan nomor KSB', function (): void {
        $customer = Customer::factory()->create(['credit_limit' => '1000000.00', 'current_balance' => '0.00']);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->set('kasbonAmount', '125000')
            ->set('kasbonNotes', 'Kasbon makan siang 5 porsi')
            ->set('kasbonDate', now()->toDateString())
            ->call('saveKasbon')
            ->assertHasNoErrors()
            ->assertDispatched('tatakula-saved');

        $entry = ReceivableLedger::query()->where('customer_id', $customer->id)->firstOrFail();

        expect($customer->fresh()->current_balance)->toBe('125000.00')
            ->and($entry->transaction_type)->toBe(LedgerType::DEBIT)
            ->and($entry->balance_after)->toBe('125000.00')
            ->and($entry->reference_number)->toStartWith('KSB-')
            ->and($entry->notes)->toBe('Kasbon makan siang 5 porsi');
    });

    it('menolak kasbon melebihi sisa plafon', function (): void {
        $customer = Customer::factory()->create(['credit_limit' => '100000.00', 'current_balance' => '80000.00']);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->set('kasbonAmount', '50000')
            ->set('kasbonNotes', 'Terlalu besar')
            ->set('kasbonDate', now()->toDateString())
            ->call('saveKasbon')
            ->assertHasErrors('credit_limit');

        expect($customer->fresh()->current_balance)->toBe('80000.00')
            ->and(ReceivableLedger::query()->count())->toBe(0);
    });

    it('mewajibkan keperluan dan menolak tanggal di masa depan', function (): void {
        $customer = Customer::factory()->create();

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->set('kasbonAmount', '1000')
            ->set('kasbonNotes', '')
            ->set('kasbonDate', now()->addDay()->toDateString())
            ->call('saveKasbon')
            ->assertHasErrors(['kasbonNotes', 'kasbonDate']);
    });
});

describe('Pelunasan', function (): void {
    it('Lunasi Semua mengisi nominal sisa tagihan dan membuat saldo nol serta status LUNAS', function (): void {
        $customer = Customer::factory()->create(['current_balance' => '275000.00']);

        Livewire::actingAs($this->cashier)
            ->test(PaymentInstallmentModal::class)
            ->call('open', $customer->id)
            ->set('amount', '1000')
            ->call('payInFull')
            ->assertSet('amount', '275000')
            ->call('savePayment')
            ->assertHasNoErrors()
            ->assertDispatched('payment-recorded');

        expect($customer->fresh()->current_balance)->toBe('0.00');

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->assertSeeHtml('data-test="status-paid"');
    });

    it('menolak pembayaran melebihi sisa tagihan', function (): void {
        $customer = Customer::factory()->create(['current_balance' => '40000.00']);

        Livewire::actingAs($this->cashier)
            ->test(PaymentInstallmentModal::class)
            ->call('open', $customer->id)
            ->set('amount', '50000')
            ->call('savePayment')
            ->assertHasErrors('amount');

        expect($customer->fresh()->current_balance)->toBe('40000.00');
    });
});

describe('Detail mutasi', function (): void {
    it('membuka detail mutasi pelanggan terpilih dengan ringkasan saldo', function (): void {
        $customer = Customer::factory()->create(['current_balance' => '125000.00']);
        $entry = ReceivableLedger::factory()->create([
            'customer_id' => $customer->id,
            'transaction_type' => LedgerType::DEBIT,
            'amount' => '125000.00',
            'balance_after' => '125000.00',
            'reference_number' => 'KSB-20260101-0001',
            'notes' => 'Kasbon makan siang',
            'recorded_by_user_id' => $this->cashier->id,
        ]);

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->call('openDetail', $entry->id)
            ->assertSet('detailEntryId', $entry->id)
            ->assertSee('KSB-20260101-0001')
            ->assertSee('Kasbon makan siang')
            ->assertSee('Saldo Sebelumnya')
            ->assertSee('Kasbon manual');
    });

    it('menolak membuka detail mutasi milik pelanggan lain', function (): void {
        $customer = Customer::factory()->create();
        $other = ReceivableLedger::factory()->create();

        Livewire::actingAs($this->cashier)
            ->test(CustomerLedgerIndex::class)
            ->call('selectCustomer', $customer->id)
            ->call('openDetail', $other->id)
            ->assertNotFound();
    });

    it('menjaga jurnal append-only', function (): void {
        $entry = ReceivableLedger::factory()->create();

        expect(fn () => $entry->update(['notes' => 'ubah']))->toThrow(\RuntimeException::class)
            ->and(fn () => $entry->delete())->toThrow(\RuntimeException::class);
    });
});
