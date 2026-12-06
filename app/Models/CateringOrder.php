<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ProductionStatus;
use App\Enums\ReceivableStatus;
use Carbon\CarbonImmutable;
use Database\Factories\CateringOrderFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

/**
 * @property int $id
 * @property int $order_id
 * @property int $customer_id
 * @property CarbonImmutable $event_date
 * @property string $delivery_time
 * @property string $delivery_address
 * @property numeric-string $total_pax
 * @property numeric-string $dp_amount
 * @property numeric-string $remaining_balance
 * @property CarbonImmutable|null $due_date
 * @property ProductionStatus $production_status
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Order $order
 * @property-read Customer $customer
 * @property-read Collection<int, ReceivableLedger> $ledgerEntries
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable([
    'order_id',
    'customer_id',
    'event_date',
    'delivery_time',
    'delivery_address',
    'total_pax',
    'dp_amount',
    'remaining_balance',
    'due_date',
    'production_status',
])]
class CateringOrder extends Model
{
    /** @use HasFactory<CateringOrderFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'event_date' => 'immutable_date',
            'due_date' => 'immutable_date',
            'total_pax' => 'decimal:2',
            'dp_amount' => 'decimal:2',
            'remaining_balance' => 'decimal:2',
            'production_status' => ProductionStatus::class,
        ];
    }

    /**
     * Status piutang pesanan katering (UNPAID, PARTIAL, PAID, OVERDUE).
     */
    public function receivableStatus(): ReceivableStatus
    {
        if (bccomp($this->remaining_balance, '0.00', 2) <= 0) {
            return ReceivableStatus::PAID;
        }

        if ($this->due_date !== null && $this->due_date->isBefore(today())) {
            return ReceivableStatus::OVERDUE;
        }

        $hasPaid = bccomp($this->dp_amount, '0.00', 2) > 0;

        if (! $hasPaid && $this->relationLoaded('order')) {
            $hasPaid = bccomp($this->remaining_balance, $this->order->final_amount, 2) < 0;
        }

        if ($hasPaid) {
            return ReceivableStatus::PARTIAL;
        }

        return ReceivableStatus::UNPAID;
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @return HasMany<ReceivableLedger, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ReceivableLedger::class);
    }

    /**
     * @return HasManyThrough<Payment, ReceivableLedger, $this>
     */
    public function payments(): HasManyThrough
    {
        return $this->hasManyThrough(Payment::class, ReceivableLedger::class);
    }
}
