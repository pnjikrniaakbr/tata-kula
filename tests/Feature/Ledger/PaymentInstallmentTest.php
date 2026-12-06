<?php

declare(strict_types=1);

namespace Tests\Feature\Ledger;

use App\Actions\Ledger\RecordPaymentInstallmentAction;
use App\Enums\PaymentStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Order;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Tests\Fakes\FakeMediaService;

beforeEach(function (): void {
    $this->cashier = User::factory()->cashier()->create();
    $this->customer = Customer::factory()->create([
        'credit_limit' => '10000000.00',
        'current_balance' => '0.00',
    ]);

    $this->fakeMedia = new FakeMediaService;
    app()->instance(MediaServiceInterface::class, $this->fakeMedia);
});

describe('RecordPaymentInstallmentAction', function (): void {
    it('mengunggah bukti transfer ke tata-kula/payments dan melunasi penuh 2 pesanan katering', function (): void {
        $this->customer->update(['current_balance' => '2000000.00']);

        $order1 = Order::factory()->catering()->create([
            'final_amount' => '1200000.00',
            'amount_paid' => '0.00',
            'payment_status' => PaymentStatus::UNPAID,
        ]);
        $catering1 = CateringOrder::factory()->create([
            'order_id' => $order1->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '1200000.00',
            'due_date' => '2026-11-10',
        ]);

        $order2 = Order::factory()->catering()->create([
            'final_amount' => '800000.00',
            'amount_paid' => '0.00',
            'payment_status' => PaymentStatus::UNPAID,
        ]);
        $catering2 = CateringOrder::factory()->create([
            'order_id' => $order2->id,
            'customer_id' => $this->customer->id,
            'remaining_balance' => '800000.00',
            'due_date' => '2026-11-15',
        ]);

        $action = app(RecordPaymentInstallmentAction::class);
        $file = UploadedFile::fake()->image('bukti_transfer.jpg');

        $payment = $action->execute($this->cashier, $this->customer, [
            'amount' => '2000000.00',
            'notes' => 'Pelunasan penuh transfer BCA',
        ], $file);

        // Bukti transfer harus diunggah ke folder tata-kula/payments
        $this->fakeMedia->assertUploadedTo('tata-kula/payments');
        expect($payment->proof_image_url)->toContain('tata-kula/payments');

        // Saldo pelanggan menjadi 0
        expect($this->customer->fresh()->current_balance)->toBe('0.00');

        // Kedua pesanan harus lunas penuh (PAID)
        expect($catering1->fresh()->remaining_balance)->toBe('0.00')
            ->and($order1->fresh()->payment_status)->toBe(PaymentStatus::PAID)
            ->and($catering2->fresh()->remaining_balance)->toBe('0.00')
            ->and($order2->fresh()->payment_status)->toBe(PaymentStatus::PAID);
    });

    it('menolak pembayaran jika nominal melebihi total sisa kasbon pelanggan', function (): void {
        $this->customer->update(['current_balance' => '500000.00']);

        $action = app(RecordPaymentInstallmentAction::class);

        expect(fn () => $action->execute($this->cashier, $this->customer, [
            'amount' => '500001.00',
        ]))->toThrow(ValidationException::class);

        $this->fakeMedia->assertNothingUploaded();
    });
});
