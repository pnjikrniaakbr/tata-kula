<?php

declare(strict_types=1);

namespace App\Livewire\Procurement;

use App\Actions\Inventory\BuildPriceTrendAction;
use App\Actions\Inventory\SaveRawMaterialAction;
use App\Enums\RawMaterialCategory;
use App\Models\RawMaterial;
use App\Models\RawMaterialPriceLog;
use App\Models\User;
use BcMath\Number;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * @property-read RawMaterial|null $viewingMaterial
 * @property-read array{entries: list<array{log: RawMaterialPriceLog, change_percent: numeric-string|null, direction: 'up'|'down'|'flat'}>, summary: array{first_price: numeric-string, latest_price: numeric-string, lowest_price: numeric-string, highest_price: numeric-string, overall_change_percent: numeric-string|null, overall_direction: 'up'|'down'|'flat'}|null} $priceTrend
 */
#[Title('Bahan Baku Dapur')]
class RawMaterialInventoryTable extends Component
{
    public string $search = '';

    public string $categoryFilter = '';

    public ?int $editingId = null;

    public string $code = '';

    public string $name = '';

    public string $category = 'lainnya';

    public string $standard_unit = 'gram';

    public string $purchase_unit = 'kg';

    public string $conversion_factor = '1000.0000';

    public string $min_stock = '500.00';

    public string $current_purchase_price = '0.00';

    public string $current_stock = '0.00';

    public string $source_note = '';

    /**
     * @var array<int, array{from_unit: string, conversion_multiplier: string}>
     */
    public array $conversions = [];

    public ?int $viewingLogId = null;

    public function mount(): void
    {
        $this->authorize('manage-procurement');
    }

    /**
     * @return Collection<int, RawMaterial>
     */
    #[Computed]
    public function materials(): Collection
    {
        return RawMaterial::query()
            ->with('unitConversions')
            ->when($this->search !== '', function (Builder $query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function (Builder $sub) use ($term): void {
                    $sub->where('name', 'ilike', $term)
                        ->orWhere('code', 'ilike', $term);
                });
            })
            ->when($this->categoryFilter !== '', function (Builder $query): void {
                $query->where('category', $this->categoryFilter);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<RawMaterialCategory>
     */
    #[Computed]
    public function categories(): array
    {
        return RawMaterialCategory::cases();
    }

    #[Computed]
    public function viewingMaterial(): ?RawMaterial
    {
        if ($this->viewingLogId === null) {
            return null;
        }

        return RawMaterial::query()->find($this->viewingLogId);
    }

    /**
     * @return array{
     *     entries: list<array{log: RawMaterialPriceLog, change_percent: numeric-string|null, direction: 'up'|'down'|'flat'}>,
     *     summary: array{first_price: numeric-string, latest_price: numeric-string, lowest_price: numeric-string, highest_price: numeric-string, overall_change_percent: numeric-string|null, overall_direction: 'up'|'down'|'flat'}|null
     * }
     */
    #[Computed]
    public function priceTrend(): array
    {
        if ($this->viewingMaterial === null) {
            return ['entries' => [], 'summary' => null];
        }

        return resolve(BuildPriceTrendAction::class)->execute($this->viewingMaterial);
    }

    public function create(): void
    {
        $this->authorize('manage-procurement');

        $this->resetForm();
        Flux::modal('material-form')->show();
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-procurement');

        $material = RawMaterial::query()->with('unitConversions')->findOrFail($id);

        $this->resetForm();
        $this->editingId = $material->id;
        $this->code = $material->code;
        $this->name = $material->name;
        $this->category = $material->category->value;
        $this->standard_unit = $material->standard_unit;
        $this->purchase_unit = $material->purchase_unit;
        $this->conversion_factor = (string) $material->conversion_factor;
        $this->min_stock = (string) $material->min_stock;
        $this->current_purchase_price = (string) $material->current_purchase_price;
        $this->current_stock = (string) $material->current_stock;
        $this->conversions = $material->unitConversions
            ->map(fn ($c) => [
                'from_unit' => $c->from_unit,
                'conversion_multiplier' => (string) $c->conversion_multiplier,
            ])
            ->values()
            ->all();

        Flux::modal('material-form')->show();
    }

    public function addConversionRow(): void
    {
        $this->conversions[] = [
            'from_unit' => '',
            'conversion_multiplier' => '1.0000',
        ];
    }

    public function removeConversionRow(int $index): void
    {
        unset($this->conversions[$index]);
        $this->conversions = array_values($this->conversions);
    }

    public function save(SaveRawMaterialAction $save): void
    {
        $this->authorize('manage-procurement');

        $this->validate([
            'code' => [
                'required',
                'string',
                'regex:/^MAT-[A-Z]{3}-\d{2}$/',
                Rule::unique('raw_materials', 'code')->ignore($this->editingId),
            ],
            'name' => ['required', 'string', 'max:150'],
            'category' => ['required', Rule::enum(RawMaterialCategory::class)],
            'standard_unit' => ['required', 'string', 'max:20'],
            'purchase_unit' => ['required', 'string', 'max:20'],
            'conversion_factor' => ['required', 'numeric', 'min:0.0001'],
            'min_stock' => ['required', 'numeric', 'min:0'],
            'current_purchase_price' => ['required', 'numeric', 'min:0'],
            'current_stock' => ['nullable', 'numeric', 'min:0'],
            'source_note' => ['nullable', 'string', 'max:255'],
            'conversions' => ['array'],
            'conversions.*.from_unit' => ['required', 'string', 'max:20'],
            'conversions.*.conversion_multiplier' => ['required', 'numeric', 'min:0.0001'],
        ], [
            'code.regex' => __('Format kode bahan harus berupa MAT-XXX-00 (contoh: MAT-AYM-01).'),
            'code.unique' => __('Kode bahan sudah digunakan.'),
        ]);

        $conversions = [];
        foreach ($this->conversions as $row) {
            $conversions[] = [
                'from_unit' => trim($row['from_unit']),
                'conversion_multiplier' => $this->normalizeDecimal($row['conversion_multiplier'], 4),
            ];
        }

        $target = $this->editingId !== null ? RawMaterial::query()->findOrFail($this->editingId) : null;

        $save->execute(
            $this->actor(),
            [
                'code' => strtoupper($this->code),
                'name' => $this->name,
                'category' => RawMaterialCategory::from($this->category),
                'standard_unit' => $this->standard_unit,
                'purchase_unit' => $this->purchase_unit,
                'conversion_factor' => $this->normalizeDecimal($this->conversion_factor, 4),
                'min_stock' => $this->normalizeDecimal($this->min_stock, 2),
                'current_purchase_price' => $this->normalizeDecimal($this->current_purchase_price, 2),
                'current_stock' => $this->normalizeDecimal($this->current_stock === '' ? '0' : $this->current_stock, 2),
                'source_note' => $this->source_note !== '' ? $this->source_note : null,
                'unit_conversions' => $conversions,
            ],
            $target,
        );
        unset($this->materials);
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        Flux::modal('material-form')->close();
        Flux::toast(
            variant: 'success',
            text: $this->editingId === null ? __('Bahan baku baru ditambahkan.') : __('Bahan baku diperbarui.'),
        );
        $this->resetForm();
    }

    public function viewLogs(int $id): void
    {
        $this->authorize('manage-procurement');

        $this->viewingLogId = $id;
        unset($this->viewingMaterial);
        Flux::modal('price-logs-modal')->show();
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

    private function actor(): User
    {
        return User::query()->findOrFail(Auth::id());
    }

    private function resetForm(): void
    {
        $this->reset([
            'editingId',
            'code',
            'name',
            'category',
            'standard_unit',
            'purchase_unit',
            'conversion_factor',
            'min_stock',
            'current_purchase_price',
            'current_stock',
            'source_note',
            'conversions',
        ]);
        $this->resetValidation();
    }
}
