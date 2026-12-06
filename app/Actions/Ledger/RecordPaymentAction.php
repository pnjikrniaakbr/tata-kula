<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Enums\LedgerType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\ReceivableLedger;
use App\Models\User;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecordPaymentAction
{
    public function __construct(
        protected GenerateDocumentNumberAction $documentNumberAction,
    ) {}

    /**
     * Catat pembayaran angsuran/pelunasan kasbon, mutasi KREDIT buku besar, dan rekonsiliasi sisa tagihan.
     *
     * @param  array{
     *     amount: numeric-string|string,
     *     payment_method?: PaymentMethod|string,
     *     catering_order_id?: int|null,
     *     reference_number?: string|null,
     *     proof_image_url?: string|null,
     *     notes?: string|null,
     *     is_dp?: bool,
     * }  $payload
     */
    public function execute(User $user, Customer $customer, array $payload): Payment
    {
        return DB::transaction(function () use ($user, $customer, $payload): Payment {
            $customerModel = Customer::query()
                ->where('id', $customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! is_numeric($payload['amount'])) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal pembayaran harus berupa angka.'),
                ]);
            }

            $amount = new Number($payload['amount']);

            if ($amount->compare('0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal pembayaran harus lebih besar dari nol.'),
                ]);
            }

            $currentBalance = new Number($customerModel->current_balance);

            if ($amount->compare($currentBalance) > 0) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal pembayaran (:paid) tidak boleh melebihi saldo piutang berjalan (:balance).', [
                        'paid' => 'Rp '.$this->formatRupiah($amount->value),
                        'balance' => 'Rp '.$this->formatRupiah($currentBalance->value),
                    ]),
                ]);
            }

            $cateringOrderId = $payload['catering_order_id'] ?? null;
            $targetCatering = null;

            if ($cateringOrderId !== null) {
                $targetCatering = CateringOrder::query()
                    ->where('id', $cateringOrderId)
                    ->lockForUpdate()
                    ->firstOrFail();

                $orderRemaining = new Number($targetCatering->remaining_balance);

                if ($amount->compare($orderRemaining) > 0) {
                    throw ValidationException::withMessages([
                        'amount' => __('Nominal pembayaran (:paid) melebihi sisa tagihan pesanan katering (:remaining).', [
                            'paid' => 'Rp '.$this->formatRupiah($amount->value),
                            'remaining' => 'Rp '.$this->formatRupiah($orderRemaining->value),
                        ]),
                    ]);
                }
            }

            $refNumber = $payload['reference_number'] ?? $this->documentNumberAction->execute(
                'PAY',
                'receivable_ledgers',
                'reference_number',
            );

            $newCustomerBalance = $currentBalance->sub($amount)->round(2);
            $customerModel->update([
                'current_balance' => $newCustomerBalance->value,
            ]);

            $ledger = ReceivableLedger::query()->create([
                'customer_id' => $customerModel->id,
                'catering_order_id' => $cateringOrderId,
                'transaction_type' => LedgerType::CREDIT,
                'amount' => $amount->round(2)->value,
                'balance_after' => $newCustomerBalance->value,
                'reference_number' => $refNumber,
                'notes' => $payload['notes'] ?? __('Pembayaran piutang kasbon'),
                'recorded_by_user_id' => $user->id,
            ]);

            $paymentMethod = $payload['payment_method'] ?? PaymentMethod::CASH;
            if (is_string($paymentMethod)) {
                $paymentMethod = PaymentMethod::tryFrom($paymentMethod) ?? PaymentMethod::CASH;
            }

            $payment = Payment::query()->create([
                'receivable_ledger_id' => $ledger->id,
                'customer_id' => $customerModel->id,
                'amount' => $amount->round(2)->value,
                'payment_method' => $paymentMethod,
                'proof_image_url' => $payload['proof_image_url'] ?? null,
                'payment_date' => now(),
                'notes' => $payload['notes'] ?? null,
                'recorded_by_user_id' => $user->id,
            ]);

            if ($targetCatering !== null) {
                $this->reconcileSingleOrder($targetCatering, $amount, ! empty($payload['is_dp']));
            } else {
                $this->reconcileFifoOrders($customerModel->id, $amount);
            }

            return $payment;
        });
    }

    private function reconcileSingleOrder(CateringOrder $cateringOrder, Number $amount, bool $isDp): void
    {
        $currentRemaining = new Number($cateringOrder->remaining_balance);
        $newRemaining = $currentRemaining->sub($amount)->round(2);

        $updates = [
            'remaining_balance' => $newRemaining->value,
        ];

        if ($isDp) {
            $currentDp = new Number($cateringOrder->dp_amount);
            $updates['dp_amount'] = $currentDp->add($amount)->round(2)->value;
        }

        $cateringOrder->update($updates);

        $order = $cateringOrder->order()->lockForUpdate()->first();
        if ($order !== null) {
            $currentPaid = new Number($order->amount_paid);
            $newPaid = $currentPaid->add($amount)->round(2);
            $isPaidOff = $newRemaining->compare('0') <= 0;

            $order->update([
                'amount_paid' => $newPaid->value,
                'payment_status' => $isPaidOff ? PaymentStatus::PAID : PaymentStatus::PARTIAL,
            ]);
        }
    }

    private function reconcileFifoOrders(int $customerId, Number $amount): void
    {
        $openOrders = CateringOrder::query()
            ->where('customer_id', $customerId)
            ->where('remaining_balance', '>', 0)
            ->orderByRaw('due_date asc nulls last')
            ->orderBy('created_at')
            ->lockForUpdate()
            ->get();

        $remainingToAllocate = clone $amount;

        foreach ($openOrders as $cateringOrder) {
            if ($remainingToAllocate->compare('0') <= 0) {
                break;
            }

            $orderRemaining = new Number($cateringOrder->remaining_balance);
            $allocated = $remainingToAllocate->compare($orderRemaining) >= 0 ? $orderRemaining : $remainingToAllocate;

            $newOrderRemaining = $orderRemaining->sub($allocated)->round(2);
            $cateringOrder->update([
                'remaining_balance' => $newOrderRemaining->value,
            ]);

            $order = $cateringOrder->order()->lockForUpdate()->first();
            if ($order !== null) {
                $curPaid = new Number($order->amount_paid);
                $newPaid = $curPaid->add($allocated)->round(2);
                $isPaidOff = $newOrderRemaining->compare('0') <= 0;

                $order->update([
                    'amount_paid' => $newPaid->value,
                    'payment_status' => $isPaidOff ? PaymentStatus::PAID : PaymentStatus::PARTIAL,
                ]);
            }

            $remainingToAllocate = $remainingToAllocate->sub($allocated);
        }
    }

    private function formatRupiah(string $value): string
    {
        if (! is_numeric($value)) {
            return $value;
        }

        $rounded = (new Number($value))->round(0)->value;
        $clean = ltrim($rounded, '-');
        $formatted = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $clean);

        return (str_starts_with($rounded, '-') ? '-' : '').$formatted;
    }
}
