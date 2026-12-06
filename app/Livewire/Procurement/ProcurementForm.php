<?php

declare(strict_types=1);

namespace App\Livewire\Procurement;

use App\Actions\Inventory\ResolveUnitMultiplierAction;
use App\Actions\Procurement\RecordProcurementAction;
use App\Models\RawMaterial;
use App\Models\RecipeItem;
use App\Models\User;
use App\Services\Media\ImageUploadRules;
use BcMath\Number;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * @property-read Collection<int, RawMaterial> $materials
 * @property-read array<int, array{subtotal: numeric-string, price_changed: bool, direction: 'up'|'down'|null, old_price: string|null, new_price: string|null, impacted_menus: int}> $lines
 * @property-read string $total
 */
#[Title('Catat Belanja Dapur')]
class ProcurementForm extends Component
{
    use WithFileUploads;

    public string $purchase_date = '';

    public string $supplier_name = '';

    public string $notes = '';

    public ?TemporaryUploadedFile $receipt = null;

    /**
     * @var array<int, array{raw_material_id: int|string|null, quantity: string, unit: string, unit_price: string}>
     */
    public array $items = [];

    public function mount(): void
    {
        $this->authorize('manage-procurement');

        $this->purchase_date = now()->toDateString();
        $this->addRow();
    }

    /**
     * @return Collection<int, RawMaterial>
     */
    #[Computed]
    public function materials(): Collection
    {
        return RawMaterial::query()->with('unitConversions')->orderBy('name')->get();
    }

    public function addRow(): void
    {
        $this->items[] = [
            'raw_material_id' => null,
            'quantity' => '1',
            'unit' => '',
            'unit_price' => '0',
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

    /**
     * Pilih bahan: isi satuan beli dan harga terakhir sebagai default.
     */
    public function updatedItems(mixed $value, ?string $key = null): void
    {
        if ($key === null || preg_match('/^(\d+)\.raw_material_id$/', $key, $m) !== 1) {
            return;
        }

        $index = (int) $m[1];
        $row = $this->items[$index] ?? null;
        if ($row === null) {
            return;
        }

        $material = $this->materials->firstWhere('id', (int) $value);

        $this->items[$index] = [
            'raw_material_id' => $row['raw_material_id'],
            'quantity' => $row['quantity'],
            'unit' => $material instanceof RawMaterial ? $material->purchase_unit : '',
            'unit_price' => $material instanceof RawMaterial ? $material->current_purchase_price : $row['unit_price'],
        ];
    }

    /**
     * Daftar satuan yang boleh dipilih untuk sebuah bahan.
     *
     * @return list<string>
     */
    public function unitOptions(RawMaterial $material): array
    {
        return array_values(array_unique([
            $material->purchase_unit,
            $material->standard_unit,
            ...$material->unitConversions->pluck('from_unit')->all(),
        ]));
    }

    /**
     * Pratinjau per baris: subtotal, deteksi perubahan harga, dan jumlah menu terdampak.
     *
     * @return array<int, array{subtotal: numeric-string, price_changed: bool, direction: 'up'|'down'|null, old_price: string|null, new_price: string|null, impacted_menus: int}>
     */
    #[Computed]
    public function lines(): array
    {
        $resolver = resolve(ResolveUnitMultiplierAction::class);
        $lines = [];

        foreach ($this->items as $index => $row) {
            $qty = $this->decimal($row['quantity']);
            $price = $this->decimal($row['unit_price']);
            $line = [
                'subtotal' => $qty->mul($price)->round(2)->value,
                'price_changed' => false,
                'direction' => null,
                'old_price' => null,
                'new_price' => null,
                'impacted_menus' => 0,
            ];

            $material = $row['raw_material_id'] !== null && $row['raw_material_id'] !== ''
                ? $this->materials->firstWhere('id', (int) $row['raw_material_id'])
                : null;

            if ($material !== null && $row['unit'] !== '' && $price->compare(new Number('0')) > 0) {
                try {
                    $multiplier = $resolver->execute($material, $row['unit']);
                    $normalized = $price->mul(new Number($material->conversion_factor))->div($multiplier, 4)->round(2);
                    $old = (new Number($material->current_purchase_price))->round(2);
                    $cmp = $normalized->compare($old);

                    if ($cmp !== 0) {
                        $line['price_changed'] = true;
                        $line['direction'] = $cmp > 0 ? 'up' : 'down';
                        $line['old_price'] = $old->value;
                        $line['new_price'] = $normalized->value;
                        $line['impacted_menus'] = RecipeItem::query()
                            ->where('raw_material_id', $material->id)
                            ->distinct()
                            ->count('menu_id');
                    }
                } catch (InvalidArgumentException) {
                    // Satuan belum valid: tidak ada pratinjau harga.
                }
            }

            $lines[$index] = $line;
        }

        return $lines;
    }

    #[Computed]
    public function total(): string
    {
        $total = new Number('0.00');
        foreach ($this->lines as $line) {
            $total = $total->add(new Number($line['subtotal']));
        }

        return $total->round(2)->value;
    }

    public function save(RecordProcurementAction $action): void
    {
        $this->authorize('manage-procurement');

        $this->validate([
            'purchase_date' => ['required', 'date'],
            'supplier_name' => ['required', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'receipt' => ImageUploadRules::optional(),
            'items' => ['required', 'array', 'min:1'],
            'items.*.raw_material_id' => ['required', 'integer', 'exists:raw_materials,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:9999999999'],
            'items.*.unit' => ['required', 'string', 'max:20'],
            'items.*.unit_price' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
        ], [
            'items.*.raw_material_id.required' => __('Pilih bahan baku.'),
            'items.*.quantity.gt' => __('Jumlah harus lebih dari 0.'),
            'items.*.unit_price.gt' => __('Harga beli harus lebih dari 0.'),
        ]);

        $user = auth()->user();
        if (! $user instanceof User) {
            abort(403);
        }

        $payload = [
            'supplier_name' => $this->supplier_name,
            'purchase_date' => $this->purchase_date,
            'notes' => $this->notes !== '' ? $this->notes : null,
            'items' => array_map(fn (array $row): array => [
                'raw_material_id' => (int) $row['raw_material_id'],
                'quantity' => $this->decimal($row['quantity'])->value,
                'unit' => $row['unit'],
                'unit_price' => $this->decimal($row['unit_price'])->value,
            ], array_values($this->items)),
        ];

        try {
            $procurement = $action->execute($user, $payload, $this->receipt);
        } catch (InvalidArgumentException $e) {
            $this->addError('items', $e->getMessage());

            return;
        }

        session()->flash('notify', __('Pengadaan :code berhasil dicatat. Stok & HPP diperbarui.', ['code' => $procurement->invoice_code]));

        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        $this->redirectRoute('procurements.index', navigate: true);
    }

    /**
     * @return numeric-string
     */
    private function numericOrZero(string $value): string
    {
        return is_numeric($value) ? $value : '0';
    }

    private function decimal(string $value): Number
    {
        return new Number($this->numericOrZero(trim($value)));
    }

    public function render(): View
    {
        return view('livewire.procurement.procurement-form');
    }
}
