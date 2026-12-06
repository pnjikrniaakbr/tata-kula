<?php

declare(strict_types=1);

namespace App\Actions\Procurement;

use App\Actions\Inventory\ResolveUnitMultiplierAction;
use App\Actions\Inventory\UpdateRawMaterialPriceAction;
use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Models\Procurement;
use App\Models\RawMaterial;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use BcMath\Number;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordProcurementAction
{
    public function __construct(
        protected MediaServiceInterface $mediaService,
        protected GenerateDocumentNumberAction $generateDocNumber,
        protected ResolveUnitMultiplierAction $resolveUnitMultiplier,
        protected UpdateRawMaterialPriceAction $updatePriceAction,
    ) {}

    /**
     * Catat dokumen pengadaan belanja bahan baku pasar ke dalam sistem.
     *
     * @param  array{
     *     supplier_name: string,
     *     purchase_date?: string|CarbonInterface|null,
     *     notes?: string|null,
     *     receipt_image_url?: string|null,
     *     items: array<int, array{
     *         raw_material_id: int,
     *         quantity: numeric-string,
     *         unit: string,
     *         unit_price: numeric-string
     *     }>
     * }  $payload
     */
    public function execute(
        User $recordedBy,
        array $payload,
        ?UploadedFile $receiptFile = null,
    ): Procurement {
        if (empty($payload['items'])) {
            throw new InvalidArgumentException('Pengadaan harus memiliki minimal satu item bahan baku.');
        }

        // 1. Unggah bukti nota fisik ke Cloudinary di luar transaksi DB
        $receiptImageUrl = $payload['receipt_image_url'] ?? null;
        if ($receiptFile !== null) {
            $receiptImageUrl = $this->mediaService->uploadImage($receiptFile, (string) config('tatakula.cloudinary_folders.receipts'));
        }

        // 2. Eksekusi mutasi basis data dalam satu transaksi atomik
        return DB::transaction(function () use ($recordedBy, $payload, $receiptImageUrl): Procurement {
            $purchaseDate = isset($payload['purchase_date'])
                ? CarbonImmutable::parse($payload['purchase_date'])
                : CarbonImmutable::today();

            $invoiceCode = $this->generateDocNumber->execute('PRC', 'procurements', 'invoice_code', $purchaseDate);

            // Kunci baris bahan baku terurut berdasarkan ID untuk menghindari deadlock
            /** @var list<int> $materialIds */
            $materialIds = collect($payload['items'])
                ->pluck('raw_material_id')
                ->unique()
                ->sort()
                ->values()
                ->all();

            /** @var Collection<int, RawMaterial> $materials */
            $materials = RawMaterial::query()
                ->whereIn('id', $materialIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $totalAmount = new Number('0.00');
            $preparedItems = [];

            foreach ($payload['items'] as $item) {
                $materialId = (int) $item['raw_material_id'];
                $material = $materials->get($materialId);

                if ($material === null) {
                    throw new InvalidArgumentException("Bahan baku dengan ID [{$materialId}] tidak ditemukan.");
                }

                $quantity = new Number($item['quantity']);
                $unitPrice = (new Number($item['unit_price']))->round(2);
                $subtotal = $quantity->mul($unitPrice)->round(2);
                $totalAmount = $totalAmount->add($subtotal);

                // Tambah stok fisik dalam standard_unit
                $multiplier = $this->resolveUnitMultiplier->execute($material, $item['unit']);
                $addedStock = $quantity->mul($multiplier);
                $newStock = (new Number($material->current_stock))->add($addedStock)->round(2);
                $material->update(['current_stock' => $newStock->value]);

                // Normalisasi harga beli ke purchase_unit: unit_price * conversion_factor / multiplier
                $convFactor = new Number($material->conversion_factor);
                $normalizedPrice = $unitPrice->mul($convFactor)->div($multiplier, 4)->round(2);

                // Cek fluktuasi harga beli
                $currentPrice = (new Number($material->current_purchase_price))->round(2);
                if ($currentPrice->compare($normalizedPrice) !== 0) {
                    $this->updatePriceAction->execute(
                        $material,
                        $normalizedPrice->value,
                        $recordedBy,
                        "Pengadaan {$invoiceCode}"
                    );
                }

                $preparedItems[] = [
                    'raw_material_id' => $material->id,
                    'quantity' => $quantity->round(2)->value,
                    'unit' => $item['unit'],
                    'unit_price' => $unitPrice->value,
                    'subtotal_price' => $subtotal->value,
                ];
            }

            /** @var Procurement $procurement */
            $procurement = Procurement::query()->create([
                'invoice_code' => $invoiceCode,
                'supplier_name' => $payload['supplier_name'],
                'purchase_date' => $purchaseDate->toDateString(),
                'total_amount' => $totalAmount->round(2)->value,
                'receipt_image_url' => $receiptImageUrl,
                'notes' => $payload['notes'] ?? null,
                'recorded_by_user_id' => $recordedBy->id,
            ]);

            foreach ($preparedItems as $itemData) {
                $procurement->items()->create($itemData);
            }

            $procurement->load(['items.rawMaterial', 'recordedBy']);

            return $procurement;
        });
    }
}
