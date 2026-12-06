<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\CustomerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $company_name
 * @property string $phone_whatsapp
 * @property string|null $address
 * @property numeric-string $credit_limit
 * @property numeric-string $current_balance
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, CateringOrder> $cateringOrders
 * @property-read Collection<int, ReceivableLedger> $ledgerEntries
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable([
    'code',
    'name',
    'company_name',
    'phone_whatsapp',
    'address',
    'credit_limit',
    'current_balance',
    'is_active',
])]
class Customer extends Model
{
    /** @use HasFactory<CustomerFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'credit_limit' => 'decimal:2',
            'current_balance' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<CateringOrder, $this>
     */
    public function cateringOrders(): HasMany
    {
        return $this->hasMany(CateringOrder::class);
    }

    /**
     * @return HasMany<ReceivableLedger, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ReceivableLedger::class);
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
