<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\RawMaterialPriceLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * @property int $id
 * @property int $raw_material_id
 * @property numeric-string $old_price
 * @property numeric-string $new_price
 * @property string|null $source_note
 * @property int $recorded_by_user_id
 * @property CarbonImmutable $recorded_at
 * @property-read RawMaterial $rawMaterial
 * @property-read User $recordedBy
 */
#[Fillable([
    'raw_material_id',
    'old_price',
    'new_price',
    'source_note',
    'recorded_by_user_id',
    'recorded_at',
])]
class RawMaterialPriceLog extends Model
{
    /** @use HasFactory<RawMaterialPriceLogFactory> */
    use HasFactory;

    public const string CREATED_AT = 'recorded_at';

    public const ?string UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('RawMaterialPriceLog bersifat append-only dan tidak boleh diubah.');
        });

        static::deleting(function (): void {
            throw new RuntimeException('RawMaterialPriceLog bersifat append-only dan tidak boleh dihapus.');
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_price' => 'decimal:2',
            'new_price' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<RawMaterial, $this>
     */
    public function rawMaterial(): BelongsTo
    {
        return $this->belongsTo(RawMaterial::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
