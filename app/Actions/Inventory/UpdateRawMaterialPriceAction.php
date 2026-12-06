<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Actions\Hpp\RecalculateAllImpactedMenusAction;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\User;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class UpdateRawMaterialPriceAction
{
    public function __construct(private readonly RecalculateAllImpactedMenusAction $recalculateMenus) {}

    /**
     * Perbarui harga beli per purchase_unit dan catat riwayat bila harga berubah.
     *
     * Baris bahan dikunci (`lockForUpdate`) agar log old_price selalu konsisten
     * pada pembaruan harga yang berjalan bersamaan. Harga sama tidak membuat log.
     * Bila harga berubah, HPP seluruh menu yang memakai bahan ini dihitung ulang
     * dalam transaksi yang sama.
     *
     * @param  numeric-string  $newPrice  Angka desimal non-negatif, mis. '38000.00'.
     * @return RawMaterialPriceLog|null Log baru, atau null bila harga tidak berubah.
     *
     * @throws InvalidArgumentException jika harga bukan angka non-negatif.
     */
    public function execute(
        RawMaterial $material,
        string $newPrice,
        User $recordedBy,
        ?string $sourceNote = null,
    ): ?RawMaterialPriceLog {
        if (preg_match('/^\d+(\.\d+)?$/', $newPrice) !== 1) {
            throw new InvalidArgumentException("Harga [{$newPrice}] harus berupa angka non-negatif.");
        }

        $price = (new Number($newPrice))->round(2);

        return DB::transaction(function () use ($material, $price, $recordedBy, $sourceNote): ?RawMaterialPriceLog {
            $locked = RawMaterial::query()
                ->whereKey($material->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $oldPrice = new Number($locked->current_purchase_price);

            if ($oldPrice->compare($price) === 0) {
                $material->setRawAttributes($locked->getAttributes(), true);

                return null;
            }

            $log = $locked->priceLogs()->create([
                'old_price' => $oldPrice->round(2)->value,
                'new_price' => $price->value,
                'source_note' => $sourceNote,
                'recorded_by_user_id' => $recordedBy->getKey(),
                'recorded_at' => now(),
            ]);

            $locked->update(['current_purchase_price' => $price->value]);
            $material->setRawAttributes($locked->getAttributes(), true);

            $this->recalculateMenus->execute([$locked->id]);

            return $log;
        });
    }
}
