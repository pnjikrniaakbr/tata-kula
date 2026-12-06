<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Enums\LedgerType;
use App\Models\Customer;
use App\Models\ReceivableLedger;
use App\Models\User;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateKasbonEntryAction
{
    /**
     * Catat mutasi DEBIT piutang baru pada buku besar dan perbarui saldo berjalan pelanggan.
     *
     * @param  array{
     *     amount: numeric-string|string,
     *     reference_number: string,
     *     catering_order_id?: int|null,
     *     notes?: string|null,
     *     net_receivable?: numeric-string|string|null,
     *     recorded_at?: CarbonImmutable|null,
     * }  $payload
     */
    public function execute(User $user, Customer $customer, array $payload): ReceivableLedger
    {
        return DB::transaction(function () use ($user, $customer, $payload): ReceivableLedger {
            $customerModel = Customer::query()
                ->where('id', $customer->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! is_numeric($payload['amount'])) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal tagihan harus berupa angka.'),
                ]);
            }

            $amount = new Number($payload['amount']);

            if ($amount->compare('0') <= 0) {
                throw ValidationException::withMessages([
                    'amount' => __('Nominal tagihan harus lebih besar dari nol.'),
                ]);
            }

            $currentBalance = new Number($customerModel->current_balance);
            $creditLimit = new Number($customerModel->credit_limit);

            $checkAmount = isset($payload['net_receivable']) && is_numeric($payload['net_receivable'])
                ? new Number($payload['net_receivable'])
                : $amount;

            $projectedBalance = $currentBalance->add($checkAmount)->round(2);

            if ($creditLimit->compare('0') > 0 && $projectedBalance->compare($creditLimit) > 0) {
                $fmtProjected = $this->formatRupiah($projectedBalance->value);
                $fmtLimit = $this->formatRupiah($creditLimit->value);

                throw ValidationException::withMessages([
                    'credit_limit' => __('Total saldo piutang (:projected) melebihi batas limit kredit pelanggan (:limit).', [
                        'projected' => 'Rp '.$fmtProjected,
                        'limit' => 'Rp '.$fmtLimit,
                    ]),
                ]);
            }

            $newBalance = $currentBalance->add($amount)->round(2);

            $customerModel->update([
                'current_balance' => $newBalance->value,
            ]);

            $entry = new ReceivableLedger;
            $entry->forceFill([
                'customer_id' => $customerModel->id,
                'catering_order_id' => $payload['catering_order_id'] ?? null,
                'transaction_type' => LedgerType::DEBIT,
                'amount' => $amount->round(2)->value,
                'balance_after' => $newBalance->value,
                'reference_number' => $payload['reference_number'],
                'notes' => $payload['notes'] ?? null,
                'recorded_by_user_id' => $user->id,
            ]);

            if (isset($payload['recorded_at'])) {
                $entry->created_at = $payload['recorded_at'];
            }

            $entry->save();

            return $entry;
        });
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
