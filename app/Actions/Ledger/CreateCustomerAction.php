<?php

declare(strict_types=1);

namespace App\Actions\Ledger;

use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;

class CreateCustomerAction
{
    public function __construct(
        protected GenerateDocumentNumberAction $documentNumberAction,
    ) {}

    /**
     * Daftarkan pelanggan/debitur baru dengan saldo piutang nol dan kode berurutan.
     *
     * @param  array{
     *     name: string,
     *     company_name?: string|null,
     *     phone_whatsapp: string,
     *     address?: string|null,
     *     credit_limit: numeric-string|string,
     * }  $payload
     */
    public function execute(array $payload): Customer
    {
        return DB::transaction(function () use ($payload): Customer {
            $code = $this->documentNumberAction->execute('CST', 'customers', 'code', null, 3);

            return Customer::query()->create([
                'code' => $code,
                'name' => $payload['name'],
                'company_name' => $payload['company_name'] ?? null,
                'phone_whatsapp' => $payload['phone_whatsapp'],
                'address' => $payload['address'] ?? null,
                'credit_limit' => $payload['credit_limit'],
                'current_balance' => '0.00',
                'is_active' => true,
            ]);
        });
    }
}
