<?php

declare(strict_types=1);

namespace App\Actions\Catering;

use App\Actions\Pos\DeductStockForOrderAction;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdvanceProductionStatusAction
{
    public function __construct(
        protected DeductStockForOrderAction $deductStockForOrderAction,
    ) {}

    /**
     * Majukan status produksi pesanan katering: PENDING -> PREPARING -> DELIVERED.
     * Saat status masuk ke PREPARING, stok bahan baku dapur otomatis dipotong.
     *
     * @throws ValidationException
     */
    public function execute(CateringOrder $cateringOrder, ProductionStatus $targetStatus): CateringOrder
    {
        return DB::transaction(function () use ($cateringOrder, $targetStatus): CateringOrder {
            $locked = CateringOrder::query()
                ->where('id', $cateringOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            $current = $locked->production_status;

            $isValid = match ($current) {
                ProductionStatus::PENDING => $targetStatus === ProductionStatus::PREPARING,
                ProductionStatus::PREPARING => $targetStatus === ProductionStatus::DELIVERED,
                ProductionStatus::DELIVERED => false,
            };

            if (! $isValid) {
                throw ValidationException::withMessages([
                    'production_status' => __('Transisi status produksi dari :from ke :to tidak valid.', [
                        'from' => $current->name,
                        'to' => $targetStatus->name,
                    ]),
                ]);
            }

            if ($targetStatus === ProductionStatus::PREPARING) {
                $order = $locked->order()->lockForUpdate()->firstOrFail();
                $this->deductStockForOrderAction->execute($order);
            }

            $locked->update([
                'production_status' => $targetStatus,
            ]);

            return $locked->refresh()->load('order');
        });
    }
}
