<?php

declare(strict_types=1);

namespace App\Actions\Hpp;

use App\Models\Menu;
use Illuminate\Support\Facades\DB;

class RecalculateAllImpactedMenusAction
{
    public function __construct(private readonly CalculateSingleMenuHppAction $calculateHpp) {}

    /**
     * Hitung ulang HPP seluruh menu yang resepnya memakai salah satu bahan terdampak.
     *
     * @param  list<int>  $rawMaterialIds
     * @return int Jumlah menu yang dihitung ulang.
     */
    public function execute(array $rawMaterialIds): int
    {
        if ($rawMaterialIds === []) {
            return 0;
        }

        return DB::transaction(function () use ($rawMaterialIds): int {
            $menus = Menu::query()
                ->whereHas('recipeItems', fn ($query) => $query->whereIn('raw_material_id', $rawMaterialIds))
                ->with('recipeItems.rawMaterial')
                ->orderBy('id')
                ->get();

            foreach ($menus as $menu) {
                $this->calculateHpp->execute($menu);
            }

            return $menus->count();
        });
    }
}
