<?php

declare(strict_types=1);

namespace App\Livewire\Ledger;

use App\Actions\Ledger\RecordPaymentInstallmentAction;
use App\Enums\PaymentMethod;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\User;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Http\UploadedFile;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class PaymentInstallmentModal extends Component
{
    use WithFileUploads;

    public ?int $customerId = null;

    public ?int $cateringOrderId = null;

    public string $amount = '';

    public string $paymentMethod = 'TRANSFER';

    public string $notes = '';

    /** @var UploadedFile|null */
    public $proof = null;

    #[On('open-payment-modal')]
    public function open(int $customerId, ?int $cateringOrderId = null): void
    {
        $this->authorize('manage-receivables');

        $this->customerId = $customerId;
        $this->cateringOrderId = $cateringOrderId;
        $this->paymentMethod = 'TRANSFER';
        $this->notes = '';
        $this->proof = null;
        $this->resetValidation();

        if ($cateringOrderId !== null) {
            $catering = CateringOrder::query()->find($cateringOrderId);
            if ($catering !== null) {
                $this->amount = (string) (float) $catering->remaining_balance;
            } else {
                $this->amount = '';
            }
        } else {
            $customer = Customer::query()->find($customerId);
            $this->amount = $customer !== null ? (string) (float) $customer->current_balance : '';
        }

        Flux::modal('payment-installment-modal')->show();
    }

    /** Isi nominal dengan seluruh sisa tagihan (pesanan terpilih atau saldo pelanggan). */
    public function payInFull(): void
    {
        $this->authorize('manage-receivables');

        $catering = $this->cateringOrderId ? CateringOrder::query()->find($this->cateringOrderId) : null;
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;
        $remaining = $catering instanceof CateringOrder ? $catering->remaining_balance : $customer?->current_balance;

        $this->amount = $remaining !== null ? rtrim(rtrim((string) $remaining, '0'), '.') : '';
    }

    public function savePayment(RecordPaymentInstallmentAction $action): void
    {
        $this->authorize('manage-receivables');

        $this->validate([
            'customerId' => ['required', 'exists:customers,id'],
            'amount' => ['required', 'numeric', 'min:1'],
            'paymentMethod' => ['required', 'in:CASH,TRANSFER,QRIS'],
            'notes' => ['nullable', 'string', 'max:500'],
            'proof' => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:5120'],
        ]);

        $customer = Customer::query()->findOrFail((int) $this->customerId);

        /** @var User $currentUser */
        $currentUser = auth()->user();

        $action->execute($currentUser, $customer, [
            'amount' => $this->amount,
            'payment_method' => PaymentMethod::from($this->paymentMethod),
            'catering_order_id' => $this->cateringOrderId,
            'notes' => $this->notes ?: null,
        ], $this->proof);

        $this->dispatch('notify', type: 'success', message: __('Pembayaran kasbon berhasil dicatat.'));
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        $this->dispatch('payment-recorded');

        Flux::modal('payment-installment-modal')->close();
        $this->reset(['customerId', 'cateringOrderId', 'amount', 'notes', 'proof']);
    }

    public function render(): View
    {
        $customer = $this->customerId ? Customer::query()->find($this->customerId) : null;
        $catering = $this->cateringOrderId ? CateringOrder::query()->find($this->cateringOrderId) : null;

        return view('livewire.ledger.payment-installment-modal', [
            'selectedCustomer' => $customer,
            'selectedCatering' => $catering,
        ]);
    }
}
