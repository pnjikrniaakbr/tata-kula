<?php

declare(strict_types=1);

namespace App\Actions\Inventory;

use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class SaveRawMaterialAction
{
    public function __construct(private readonly UpdateRawMaterialPriceAction $updatePrice) {}

    /**
     * Simpan master bahan baku.
     *
     * Create: semua kolom disimpan, harga awal tidak membuat log riwayat.
     * Update: stok tidak disentuh (hanya berubah lewat belanja/penjualan);
     * perubahan harga didelegasikan ke UpdateRawMaterialPriceAction agar tercatat di log.
     * Bila `unit_conversions` diberikan, daftar konversi bahan disinkronkan penuh
     * (to_unit selalu standard_unit bahan); bila tidak diberikan, konversi tidak disentuh.
     *
     * @param  array{
     *     code: string,
     *     name: string,
     *     category: RawMaterialCategory,
     *     standard_unit: string,
     *     purchase_unit: string,
     *     conversion_factor: numeric-string,
     *     min_stock: numeric-string,
     *     current_purchase_price: numeric-string,
     *     current_stock?: numeric-string,
     *     source_note?: string|null,
     *     unit_conversions?: list<array{from_unit: string, conversion_multiplier: numeric-string}>,
     * }  $data
     */
    public function execute(User $actor, array $data, ?RawMaterial $material = null): RawMaterial
    {
        return DB::transaction(function () use ($actor, $data, $material): RawMaterial {
            $master = [
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => $data['category'],
                'standard_unit' => $data['standard_unit'],
                'purchase_unit' => $data['purchase_unit'],
                'conversion_factor' => $data['conversion_factor'],
                'min_stock' => $data['min_stock'],
            ];

            if ($material === null) {
                $saved = RawMaterial::query()->create([
                    ...$master,
                    'current_stock' => $data['current_stock'] ?? '0.00',
                    'current_purchase_price' => $data['current_purchase_price'],
                ]);
            } else {
                $material->update($master);

                $this->updatePrice->execute(
                    $material,
                    $data['current_purchase_price'],
                    $actor,
                    $data['source_note'] ?? null,
                );

                $saved = $material;
            }

            if (array_key_exists('unit_conversions', $data)) {
                $saved->unitConversions()->delete();

                foreach ($data['unit_conversions'] as $conversion) {
                    $saved->unitConversions()->create([
                        'from_unit' => $conversion['from_unit'],
                        'to_unit' => $saved->standard_unit,
                        'conversion_multiplier' => $conversion['conversion_multiplier'],
                    ]);
                }

                $saved->unsetRelation('unitConversions');
            }

            return $saved;
        });
    }
}
