<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentMethod;
use Carbon\CarbonImmutable;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $receivable_ledger_id
 * @property int $customer_id
 * @property numeric-string $amount
 * @property PaymentMethod $payment_method
 * @property string|null $proof_image_url
 * @property CarbonImmutable $payment_date
 * @property string|null $notes
 * @property int $recorded_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read ReceivableLedger|null $receivableLedger
 * @property-read Customer $customer
 * @property-read User $recordedBy
 * @property-read string $payment_number
 */
#[Fillable([
    'receivable_ledger_id',
    'customer_id',
    'amount',
    'payment_method',
    'proof_image_url',
    'payment_date',
    'notes',
    'recorded_by_user_id',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'payment_method' => PaymentMethod::class,
            'payment_date' => 'immutable_datetime',
        ];
    }

    /**
     * @return BelongsTo<ReceivableLedger, $this>
     */
    public function receivableLedger(): BelongsTo
    {
        return $this->belongsTo(ReceivableLedger::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }

    public function cateringOrder(): ?CateringOrder
    {
        return $this->receivableLedger?->cateringOrder;
    }

    public function getPaymentNumberAttribute(): string
    {
        if ($this->receivableLedger !== null) {
            return $this->receivableLedger->reference_number;
        }

        return 'PAY-'.($this->created_at?->format('Ymd') ?? now()->format('Ymd')).'-'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }
}
