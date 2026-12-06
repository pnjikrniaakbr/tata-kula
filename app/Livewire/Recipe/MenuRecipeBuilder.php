<?php

declare(strict_types=1);

namespace App\Livewire\Recipe;

use App\Actions\Hpp\PreviewMenuRecipeAction;
use App\Actions\Hpp\SaveMenuRecipeAction;
use App\Enums\MarginStatus;
use App\Enums\MenuCategory;
use App\Models\Menu;
use App\Models\RawMaterial;
use App\Services\Media\ImageUploadRules;
use BcMath\Number;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Penyusun Formula Resep & HPP')]
class MenuRecipeBuilder extends Component
{
    use WithFileUploads;

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $category = 'makanan';

    public string $description = '';

    public string $selling_price = '0.00';

    public string $overhead_percentage = '10.00';

    public string $target_margin_percentage = '35.00';

    public ?string $existing_image_url = null;

    public bool $is_active = true;

    public ?TemporaryUploadedFile $photo = null;

    /**
     * @var array<int, array{raw_material_id: int|string|null, quantity_needed: string}>
     */
    public array $items = [];

    public function mount(?Menu $menu = null): void
    {
        $this->authorize('manage-recipes');

        if ($menu !== null && $menu->exists) {
            $this->editingId = $menu->id;
            $this->code = $menu->code;
            $this->name = $menu->name;
            $this->category = $menu->category->value;
            $this->description = $menu->description ?? '';
            $this->selling_price = (string) $menu->selling_price;
            $this->overhead_percentage = (string) $menu->overhead_percentage;
            $this->target_margin_percentage = (string) $menu->target_margin_percentage;
            $this->existing_image_url = $menu->image_url;
            $this->is_active = $menu->is_active;

            $this->items = $menu->recipeItems
                ->map(fn ($item) => [
                    'raw_material_id' => $item->raw_material_id,
                    'quantity_needed' => (string) $item->quantity_needed,
                ])
                ->values()
                ->all();
        } else {
            $this->overhead_percentage = (string) config('tatakula.default_overhead_percentage', '10.00');
            $this->target_margin_percentage = (string) config('tatakula.default_target_margin_percentage', '35.00');
            $this->category = MenuCategory::MAKANAN->value;
            $this->selling_price = '0.00';
            $this->items = [];
        }

        if ($this->items === []) {
            $this->addRow();
        }
    }

    /**
     * @return Collection<int, RawMaterial>
     */
    #[Computed]
    public function availableMaterials(): Collection
    {
        return RawMaterial::query()
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<MenuCategory>
     */
    #[Computed]
    public function categories(): array
    {
        return MenuCategory::cases();
    }

    /**
     * @return array{
     *     lines: array<int, array{unit_price: numeric-string, standard_unit: string, purchase_unit: string, subtotal: numeric-string}>,
     *     material_cost: numeric-string,
     *     overhead_amount: numeric-string,
     *     hpp: numeric-string,
     *     margin: numeric-string,
     *     status: MarginStatus,
     *     recommended_price: numeric-string,
     * }
     */
    #[Computed]
    public function preview(): array
    {
        $selling = is_numeric($this->selling_price) ? (new Number($this->selling_price))->round(2)->value : '0.00';
        $overhead = is_numeric($this->overhead_percentage) ? (new Number($this->overhead_percentage))->round(2)->value : '0.00';
        $target = is_numeric($this->target_margin_percentage) ? (new Number($this->target_margin_percentage))->round(2)->value : '0.00';

        return resolve(PreviewMenuRecipeAction::class)->execute(
            $this->items,
            $selling,
            $overhead,
            $target,
        );
    }

    public function addRow(): void
    {
        $this->items[] = [
            'raw_material_id' => null,
            'quantity_needed' => '0.0000',
        ];
    }

    public function removeRow(int $index): void
    {
        unset($this->items[$index]);
        $this->items = array_values($this->items);

        if ($this->items === []) {
            $this->addRow();
        }
    }

    public function save(SaveMenuRecipeAction $saveAction): void
    {
        $this->authorize('manage-recipes');

        $this->validate([
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('menus', 'code')->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::enum(MenuCategory::class)],
            'description' => ['nullable', 'string', 'max:1000'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'overhead_percentage' => ['required', 'numeric', 'min:0'],
            'target_margin_percentage' => ['required', 'numeric', 'min:0', 'lt:100'],
            'photo' => ImageUploadRules::optional(),
            'items' => ['array'],
            'items.*.raw_material_id' => ['nullable', 'integer', 'exists:raw_materials,id'],
            'items.*.quantity_needed' => ['nullable', 'numeric', 'min:0'],
        ], [
            'code.unique' => __('Kode menu sudah digunakan.'),
            'target_margin_percentage.lt' => __('Target margin harus lebih kecil dari 100%.'),
        ]);

        $filteredItems = [];
        $materialIds = [];

        foreach ($this->items as $index => $row) {
            if ($row['raw_material_id'] === null || $row['raw_material_id'] === '') {
                continue;
            }

            $materialId = (int) $row['raw_material_id'];
            if (in_array($materialId, $materialIds, true)) {
                $this->addError("items.{$index}.raw_material_id", __('Bahan baku tidak boleh duplikat dalam satu resep.'));

                return;
            }

            $materialIds[] = $materialId;
            $qty = $this->normalizeDecimal((string) $row['quantity_needed'], 4);

            $filteredItems[] = [
                'raw_material_id' => $materialId,
                'quantity_needed' => $qty,
            ];
        }

        $targetMenu = $this->editingId !== null ? Menu::query()->findOrFail($this->editingId) : null;

        $saveAction->execute(
            [
                'code' => strtoupper(trim($this->code)),
                'name' => trim($this->name),
                'category' => MenuCategory::from($this->category),
                'description' => trim($this->description) !== '' ? trim($this->description) : null,
                'selling_price' => $this->normalizeDecimal($this->selling_price, 2),
                'overhead_percentage' => $this->normalizeDecimal($this->overhead_percentage, 2),
                'target_margin_percentage' => $this->normalizeDecimal($this->target_margin_percentage, 2),
                'is_active' => $this->is_active,
                'items' => $filteredItems,
            ],
            $targetMenu,
            $this->photo,
        );

        Flux::toast(
            variant: 'success',
            text: $this->editingId === null ? __('Menu dan resep berhasil dibuat.') : __('Formula resep berhasil diperbarui.'),
        );

        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        $this->redirectRoute('menus.index', navigate: true);
    }

    /**
     * @return numeric-string
     */
    private function normalizeDecimal(string $value, int $scale): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Nilai desimal tidak valid.');
        }

        return (new Number($value))->round($scale)->value;
    }
}
