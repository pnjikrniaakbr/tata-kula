<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Models\Customer;
use App\Models\ReceivableLedger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecordManualKasbonAction
{
    public function __construct(
        protected GenerateDocumentNumberAction $documentNumberAction,
        protected CreateKasbonEntryAction $createKasbonEntryAction,
    ) {}

    /**
     * Catat kasbon manual (tanpa pesanan) dengan nomor referensi KSB berurutan.
     *
     * @param  numeric-string|string  $amount
     */
    public function execute(User $user, Customer $customer, string $amount, ?string $notes, ?CarbonImmutable $recordedAt = null): ReceivableLedger
    {
        return DB::transaction(function () use ($user, $customer, $amount, $notes, $recordedAt): ReceivableLedger {
            $reference = $this->documentNumberAction->execute('KSB', 'receivable_ledgers', 'reference_number');

            return $this->createKasbonEntryAction->execute($user, $customer, [
                'amount' => $amount,
                'reference_number' => $reference,
                'notes' => $notes,
                'recorded_at' => $recordedAt,
            ]);
        });
    }
}
