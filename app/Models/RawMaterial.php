<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RawMaterialCategory;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Database\Factories\RawMaterialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property RawMaterialCategory $category
 * @property string $standard_unit
 * @property string $purchase_unit
 * @property numeric-string $conversion_factor
 * @property numeric-string $min_stock
 * @property numeric-string $current_stock
 * @property numeric-string $current_purchase_price
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, UnitConversion> $unitConversions
 * @property-read Collection<int, RawMaterialPriceLog> $priceLogs
 * @property-read Collection<int, RecipeItem> $recipeItems
 */
#[Fillable([
    'code',
    'name',
    'category',
    'standard_unit',
    'purchase_unit',
    'conversion_factor',
    'min_stock',
    'current_stock',
    'current_purchase_price',
])]
class RawMaterial extends Model
{
    /** @use HasFactory<RawMaterialFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => RawMaterialCategory::class,
            'conversion_factor' => 'decimal:4',
            'min_stock' => 'decimal:2',
            'current_stock' => 'decimal:2',
            'current_purchase_price' => 'decimal:2',
        ];
    }

    /**
     * Scope a query to only include raw materials at or below minimum stock threshold.
     *
     * @param  Builder<static>  $query
     */
    public function scopeLowStock(Builder $query): void
    {
        $query->whereColumn('current_stock', '<=', 'min_stock');
    }

    /**
     * @return HasMany<UnitConversion, $this>
     */
    public function unitConversions(): HasMany
    {
        return $this->hasMany(UnitConversion::class);
    }

    /**
     * @return HasMany<RecipeItem, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    /**
     * @return HasMany<RawMaterialPriceLog, $this>
     */
    public function priceLogs(): HasMany
    {
        return $this->hasMany(RawMaterialPriceLog::class);
    }

    /**
     * @return HasMany<ProcurementItem, $this>
     */
    public function procurementItems(): HasMany
    {
        return $this->hasMany(ProcurementItem::class);
    }

    /**
     * Status ketersediaan stok: habis (<= 0), menipis (<= min_stock), atau aman (> min_stock).
     *
     * @return 'out_of_stock'|'low_stock'|'safe'
     */
    public function stockStatus(): string
    {
        $current = new Number($this->current_stock);
        if ($current->compare(new Number('0')) <= 0) {
            return 'out_of_stock';
        }

        $min = new Number($this->min_stock);
        if ($current->compare($min) <= 0) {
            return 'low_stock';
        }

        return 'safe';
    }

    public function stockStatusLabel(): string
    {
        return match ($this->stockStatus()) {
            'out_of_stock' => 'Habis',
            'low_stock' => 'Menipis',
            'safe' => 'Aman',
        };
    }

    public function stockStatusColor(): string
    {
        return match ($this->stockStatus()) {
            'out_of_stock' => 'rose',
            'low_stock' => 'amber',
            'safe' => 'emerald',
        };
    }
}
