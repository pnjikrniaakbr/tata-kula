<?php

declare(strict_types=1);

namespace App\Actions\Hpp;

use App\Enums\MenuCategory;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Services\Media\Contracts\MediaServiceInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SaveMenuRecipeAction
{
    public function __construct(
        private readonly CalculateSingleMenuHppAction $calculateHpp,
        private readonly MediaServiceInterface $mediaService,
    ) {}

    /**
     * Simpan data menu, unggah foto (bila ada), sinkronisasi item resep, dan kalkulasi HPP.
     *
     * @param array{
     *     code: string,
     *     name: string,
     *     category: MenuCategory,
     *     description?: string|null,
     *     selling_price: numeric-string,
     *     overhead_percentage: numeric-string,
     *     target_margin_percentage: numeric-string,
     *     image_url?: string|null,
     *     is_active?: bool,
     *     items: array<int, array{
     *         raw_material_id: int,
     *         quantity_needed: numeric-string,
     *     }>,
     * } $data
     *
     * @throws InvalidArgumentException jika terdapat bahan baku duplikat atau bahan tidak ditemukan.
     */
    public function execute(array $data, ?Menu $menu = null, ?UploadedFile $photo = null): Menu
    {
        $materialIds = array_column($data['items'], 'raw_material_id');
        if (count($materialIds) !== count(array_unique($materialIds))) {
            throw new InvalidArgumentException('Bahan baku tidak boleh duplikat dalam satu resep.');
        }

        $replacedImageUrl = null;

        if ($photo !== null) {
            $folder = (string) config('tatakula.cloudinary_folders.menus', 'tata-kula/menus');
            $data['image_url'] = $this->mediaService->uploadImage($photo, $folder);

            if ($menu !== null && $menu->image_url !== null && $menu->image_url !== $data['image_url']) {
                $replacedImageUrl = $menu->image_url;
            }
        }

        $saved = DB::transaction(function () use ($data, $menu, $materialIds): Menu {
            $menu ??= new Menu;

            $menu->fill([
                'code' => $data['code'],
                'name' => $data['name'],
                'category' => $data['category'],
                'description' => $data['description'] ?? null,
                'selling_price' => $data['selling_price'],
                'overhead_percentage' => $data['overhead_percentage'],
                'target_margin_percentage' => $data['target_margin_percentage'],
                'image_url' => $data['image_url'] ?? $menu->image_url,
                'is_active' => $data['is_active'] ?? $menu->is_active ?? true,
            ]);
            $menu->save();

            $materials = RawMaterial::query()
                ->whereIn('id', $materialIds)
                ->get()
                ->keyBy('id');

            foreach ($data['items'] as $item) {
                if (! $materials->has($item['raw_material_id'])) {
                    throw new InvalidArgumentException("Bahan baku ID [{$item['raw_material_id']}] tidak ditemukan.");
                }
            }

            $menu->recipeItems()->delete();

            foreach ($data['items'] as $item) {
                $material = $materials->get($item['raw_material_id']);
                $menu->recipeItems()->create([
                    'raw_material_id' => $material->id,
                    'quantity_needed' => $item['quantity_needed'],
                    'unit' => $material->standard_unit,
                    'subtotal_cost' => '0.00',
                ]);
            }

            $menu->load('recipeItems.rawMaterial');
            $this->calculateHpp->execute($menu);

            return $menu;
        });

        $this->mediaService->deleteByUrl($replacedImageUrl);

        return $saved;
    }
}
