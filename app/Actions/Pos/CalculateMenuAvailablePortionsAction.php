<?php

declare(strict_types=1);

namespace App\Actions\Pos;

use App\Models\Menu;
use BcMath\Number;
use Illuminate\Database\Eloquent\Collection;

class CalculateMenuAvailablePortionsAction
{
    /**
     * Hitung porsi menu yang dapat disajikan berdasarkan stok bahan baku saat ini.
     *
     * Formula: min(floor(current_stock / quantity_needed)) untuk setiap item resep.
     * Dilakukan secara bulk (eager loading) tanpa query N+1.
     *
     * @param  Collection<int, Menu>|null  $menus
     * @return array<int, int|null> Porsi tersedia per menu_id. null jika menu tidak memiliki resep.
     */
    public function execute(?Collection $menus = null): array
    {
        $collection = $menus ?? Menu::query()
            ->where('is_active', true)
            ->with('recipeItems.rawMaterial')
            ->get();

        $collection->loadMissing('recipeItems.rawMaterial');

        $result = [];

        foreach ($collection as $menu) {
            if ($menu->recipeItems->isEmpty()) {
                $result[$menu->id] = null;

                continue;
            }

            $minPortions = PHP_INT_MAX;

            foreach ($menu->recipeItems as $recipeItem) {
                $material = $recipeItem->rawMaterial;
                $stock = new Number($material->current_stock);
                $needed = new Number($recipeItem->quantity_needed);

                if ($stock <= new Number('0') || $needed <= new Number('0')) {
                    $minPortions = 0;
                    break;
                }

                $portions = (int) $stock->div($needed, 0)->value;
                if ($portions < $minPortions) {
                    $minPortions = max(0, $portions);
                }
            }

            $result[$menu->id] = $minPortions === PHP_INT_MAX ? 0 : $minPortions;
        }

        return $result;
    }
}
