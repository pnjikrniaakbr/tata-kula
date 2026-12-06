<?php

declare(strict_types=1);

namespace App\Actions\Pos;

use App\Models\Order;
use App\Models\RawMaterial;
use BcMath\Number;
use Illuminate\Support\Facades\DB;

class DeductStockForOrderAction
{
    /**
     * Potong stok bahan baku dapur berdasarkan resep dari setiap menu yang dipesan.
     *
     * Diurutkan berdasarkan raw_material_id secara konsisten untuk mencegah deadlock
     * pada konkurensi kasir ganda (pessimistic lock via lockForUpdate).
     */
    public function execute(Order $order): void
    {
        $order->loadMissing('items.menu.recipeItems');

        $deductions = [];

        foreach ($order->items as $orderItem) {
            $menu = $orderItem->menu;
            $orderQty = new Number($orderItem->quantity);

            foreach ($menu->recipeItems as $recipeItem) {
                $materialId = $recipeItem->raw_material_id;
                $portionNeeded = new Number($recipeItem->quantity_needed);
                $totalForLine = $portionNeeded->mul($orderQty);

                if (! isset($deductions[$materialId])) {
                    $deductions[$materialId] = $totalForLine;
                } else {
                    $deductions[$materialId] = $deductions[$materialId]->add($totalForLine);
                }
            }
        }

        if ($deductions === []) {
            return;
        }

        // Urutkan id bahan baku secara konsisten untuk mencegah deadlock antartransaksi kasir
        ksort($deductions);

        DB::transaction(function () use ($deductions): void {
            $materialIds = array_keys($deductions);

            $materials = RawMaterial::query()
                ->whereIn('id', $materialIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($deductions as $materialId => $needed) {
                $material = $materials->get($materialId);
                if ($material === null) {
                    continue;
                }

                $currentStock = new Number($material->current_stock);
                $newStock = $currentStock->sub($needed)->round(2);

                $material->update([
                    'current_stock' => $newStock->value,
                ]);
            }
        });
    }
}
