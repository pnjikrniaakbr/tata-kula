<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ProcurementItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $procurement_id
 * @property int $raw_material_id
 * @property numeric-string $quantity
 * @property string $unit
 * @property numeric-string $unit_price
 * @property numeric-string $subtotal_price
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Procurement $procurement
 * @property-read RawMaterial $rawMaterial
 */
#[Fillable([
    'procurement_id',
    'raw_material_id',
    'quantity',
    'unit',
    'unit_price',
    'subtotal_price',
])]
class ProcurementItem extends Model
{
    /** @use HasFactory<ProcurementItemFactory> */
    use HasFactory;

    protected $table = 'procurement_items';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quantity' => 'decimal:2',
            'unit_price' => 'decimal:2',
            'subtotal_price' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsTo<Procurement, $this>
     */
    public function procurement(): BelongsTo
    {
        return $this->belongsTo(Procurement::class);
    }

    /**
     * @return BelongsTo<RawMaterial, $this>
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }
}
