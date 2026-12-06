<?php

declare(strict_types=1);

namespace App\Actions\Pos;

use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FinalizeOrderTransactionAction
{
    public function __construct(
        private readonly GenerateDocumentNumberAction $documentNumber,
        private readonly DeductStockForOrderAction $deductStock,
    ) {}

    /**
     * Finalisasi transaksi kasir warung: simpan order, snapshot harga & HPP dari DB, potong stok.
     *
     * Harga dan HPP selalu diambil dari database, bukan dari klien.
     *
     * @param array{
     *     order_type: OrderType,
     *     items: list<array{menu_id: int, quantity: numeric-string, notes?: string|null}>,
     *     discount_amount?: numeric-string,
     *     payment_method: PaymentMethod,
     *     amount_paid: numeric-string,
     *     notes?: string|null,
     * } $payload
     *
     * @throws ValidationException
     */
    public function execute(User $cashier, array $payload): Order
    {
        if ($payload['items'] === []) {
            throw ValidationException::withMessages(['items' => __('Keranjang masih kosong.')]);
        }

        return DB::transaction(function () use ($cashier, $payload): Order {
            $menuIds = array_values(array_unique(array_map(
                fn (array $item): int => $item['menu_id'],
                $payload['items'],
            )));

            $menus = Menu::query()
                ->whereIn('id', $menuIds)
                ->where('is_active', true)
                ->get()
                ->keyBy('id');

            $subtotal = new Number('0.00');
            $lines = [];

            foreach ($payload['items'] as $item) {
                $menu = $menus->get($item['menu_id']);
                if ($menu === null) {
                    throw ValidationException::withMessages([
                        'items' => __('Menu tidak ditemukan atau sudah dinonaktifkan.'),
                    ]);
                }

                $quantity = new Number($item['quantity']);
                if ($quantity <= new Number('0')) {
                    throw ValidationException::withMessages(['items' => __('Jumlah porsi harus lebih dari nol.')]);
                }

                $lineSubtotal = $quantity->mul(new Number($menu->selling_price))->round(2);
                $subtotal = $subtotal->add($lineSubtotal);

                $lines[] = [
                    'menu_id' => $menu->id,
                    'quantity' => $quantity->round(2)->value,
                    'unit_price' => $menu->selling_price,
                    'unit_hpp' => $menu->current_hpp,
                    'subtotal_price' => $lineSubtotal->value,
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $discount = new Number($payload['discount_amount'] ?? '0.00');
            if ($discount < new Number('0') || $discount > $subtotal) {
                throw ValidationException::withMessages([
                    'discount_amount' => __('Diskon tidak boleh negatif atau melebihi subtotal.'),
                ]);
            }

            $finalAmount = $subtotal->sub($discount)->round(2);
            $amountPaid = new Number($payload['amount_paid']);
            $isCash = $payload['payment_method'] === PaymentMethod::CASH;

            if ($isCash && $amountPaid < $finalAmount) {
                throw ValidationException::withMessages([
                    'amount_paid' => __('Uang tunai yang diterima kurang dari total tagihan.'),
                ]);
            }

            // Non-tunai (QRIS/Transfer) dibayar pas senilai tagihan.
            $effectivePaid = $isCash ? $amountPaid : $finalAmount;
            $change = $effectivePaid->sub($finalAmount)->round(2);

            $order = Order::query()->create([
                'invoice_number' => $this->documentNumber->execute('TRX', 'orders', 'invoice_number'),
                'order_type' => $payload['order_type'],
                'status' => OrderStatus::COMPLETED,
                'payment_status' => PaymentStatus::PAID,
                'payment_method' => $payload['payment_method'],
                'subtotal' => $subtotal->round(2)->value,
                'discount_amount' => $discount->round(2)->value,
                'final_amount' => $finalAmount->value,
                'amount_paid' => $effectivePaid->round(2)->value,
                'change_due' => $change->value,
                'notes' => $payload['notes'] ?? null,
                'cashier_user_id' => $cashier->id,
            ]);

            $order->items()->createMany($lines);

            $this->deductStock->execute($order);

            return $order->load('items');
        });
    }
}
