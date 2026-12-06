<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProcurementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $invoice_code
 * @property string $supplier_name
 * @property CarbonImmutable $purchase_date
 * @property numeric-string $total_amount
 * @property string|null $receipt_image_url
 * @property string|null $notes
 * @property int $recorded_by_user_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ProcurementItem> $items
 * @property-read User $recordedBy
 */
#[Fillable([
    'invoice_code',
    'supplier_name',
    'purchase_date',
    'total_amount',
    'receipt_image_url',
    'notes',
    'recorded_by_user_id',
])]
class Procurement extends Model
{
    /** @use HasFactory<ProcurementFactory> */
    use HasFactory;

    protected $table = 'procurements';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'purchase_date' => 'immutable_date',
            'total_amount' => 'decimal:2',
        ];
    }

    /**
     * @return HasMany<ProcurementItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(ProcurementItem::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
