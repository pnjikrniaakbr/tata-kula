<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LedgerType;
use Carbon\CarbonImmutable;
use Database\Factories\ReceivableLedgerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * @property int $id
 * @property int $customer_id
 * @property int|null $catering_order_id
 * @property LedgerType $transaction_type
 * @property numeric-string $amount
 * @property numeric-string $balance_after
 * @property string $reference_number
 * @property string|null $notes
 * @property int $recorded_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Customer $customer
 * @property-read CateringOrder|null $cateringOrder
 * @property-read User $recordedBy
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable([
    'customer_id',
    'catering_order_id',
    'transaction_type',
    'amount',
    'balance_after',
    'reference_number',
    'notes',
    'recorded_by_user_id',
])]
class ReceivableLedger extends Model
{
    /** @use HasFactory<ReceivableLedgerFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('ReceivableLedger bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('ReceivableLedger bersifat append-only dan tidak boleh dihapus.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'transaction_type' => LedgerType::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<CateringOrder, $this>
     */
    public function cateringOrder(): BelongsTo
    {
        return $this->belongsTo(CateringOrder::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
