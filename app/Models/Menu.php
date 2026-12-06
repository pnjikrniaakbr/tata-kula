<?php

declare(strict_types=1);

namespace App\Models;

use App\Actions\Hpp\CalculateMenuMarginAction;
use App\Enums\MarginStatus;
use App\Enums\MenuCategory;
use Carbon\CarbonImmutable;
use Database\Factories\MenuFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property MenuCategory $category
 * @property string|null $description
 * @property numeric-string $selling_price
 * @property numeric-string $current_hpp
 * @property numeric-string $overhead_percentage
 * @property numeric-string $target_margin_percentage
 * @property string|null $image_url
 * @property bool $is_active
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, RecipeItem> $recipeItems
 * @property-read Collection<int, RawMaterial> $rawMaterials
 * @property-read Collection<int, OrderItem> $orderItems
 * @property-read numeric-string $margin_percentage
 * @property-read MarginStatus $margin_status
 * @property-read numeric-string $recommended_price
 */
#[Fillable([
    'code',
    'name',
    'category',
    'description',
    'selling_price',
    'current_hpp',
    'overhead_percentage',
    'target_margin_percentage',
    'image_url',
    'is_active',
])]
class Menu extends Model
{
    /** @use HasFactory<MenuFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'category' => MenuCategory::class,
            'selling_price' => 'decimal:2',
            'current_hpp' => 'decimal:2',
            'overhead_percentage' => 'decimal:2',
            'target_margin_percentage' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<RecipeItem, $this>
     */
    public function recipeItems(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return BelongsToMany<RawMaterial, $this>
     */
    public function rawMaterials(): BelongsToMany
    {
        return $this->belongsToMany(RawMaterial::class, 'recipe_items')
            ->withPivot(['quantity_needed', 'unit', 'subtotal_cost'])
            ->withTimestamps();
    }

    /**
     * Margin laba kotor dalam persen (didelegasikan ke CalculateMenuMarginAction).
     *
     * @return Attribute<numeric-string, never>
     */
    protected function marginPercentage(): Attribute
    {
        return Attribute::get(fn (): string => resolve(CalculateMenuMarginAction::class)->marginPercentage($this));
    }

    /**
     * @return Attribute<MarginStatus, never>
     */
    protected function marginStatus(): Attribute
    {
        return Attribute::get(fn (): MarginStatus => resolve(CalculateMenuMarginAction::class)->status($this));
    }

    /**
     * @return Attribute<numeric-string, never>
     */
    protected function recommendedPrice(): Attribute
    {
        return Attribute::get(fn (): string => resolve(CalculateMenuMarginAction::class)->recommendedPrice($this));
    }
}
