<?php

declare(strict_types=1);

namespace App\Actions\Catering;

use App\Actions\Ledger\CreateKasbonEntryAction;
use App\Actions\Ledger\RecordPaymentAction;
use App\Actions\Pos\DeductStockForOrderAction;
use App\Actions\Shared\GenerateDocumentNumberAction;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\User;
use BcMath\Number;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateCateringOrderAction
{
    public function __construct(
        protected GenerateDocumentNumberAction $documentNumberAction,
        protected CreateKasbonEntryAction $createKasbonEntryAction,
        protected RecordPaymentAction $recordPaymentAction,
        protected DeductStockForOrderAction $deductStockForOrderAction,
    ) {}

    /**
     * Buat pesanan katering lengkap: order, item, catering_order, pencatatan piutang kasbon,
     * penerimaan uang muka (DP), dan pemotongan stok bahan baku dapur.
     *
     * @param  array{
     *     customer_id: int,
     *     event_date: string,
     *     delivery_time: string,
     *     delivery_address: string,
     *     total_pax: numeric-string|string|int,
     *     items: list<array{menu_id: int, quantity: numeric-string|string|int, notes?: string|null}>,
     *     discount_amount?: numeric-string|string,
     *     payment_method?: PaymentMethod|string,
     *     dp_amount?: numeric-string|string,
     *     dp_payment_method?: PaymentMethod|string,
     *     due_date?: string|null,
     *     notes?: string|null,
     *     deduct_stock_now?: bool,
     * }  $payload
     *
     * @throws ValidationException
     */
    public function execute(User $cashier, array $payload): CateringOrder
    {
        if (empty($payload['items'])) {
            throw ValidationException::withMessages([
                'items' => __('Daftar item pesanan katering tidak boleh kosong.'),
            ]);
        }

        return DB::transaction(function () use ($cashier, $payload): CateringOrder {
            $customer = Customer::query()
                ->where('id', $payload['customer_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $menuIds = array_values(array_unique(array_map(
                fn (array $item): int => (int) $item['menu_id'],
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
                $menu = $menus->get((int) $item['menu_id']);
                if ($menu === null) {
                    throw ValidationException::withMessages([
                        'items' => __('Menu tidak ditemukan atau sudah dinonaktifkan.'),
                    ]);
                }

                $rawQty = (string) $item['quantity'];
                if (! is_numeric($rawQty)) {
                    throw ValidationException::withMessages([
                        'items' => __('Jumlah porsi menu katering harus berupa angka.'),
                    ]);
                }

                $qty = new Number($rawQty);
                if ($qty->compare('0') <= 0) {
                    throw ValidationException::withMessages([
                        'items' => __('Jumlah porsi menu katering harus lebih besar dari nol.'),
                    ]);
                }

                $lineSubtotal = $qty->mul(new Number($menu->selling_price))->round(2);
                $subtotal = $subtotal->add($lineSubtotal);

                $lines[] = [
                    'menu_id' => $menu->id,
                    'quantity' => $qty->round(2)->value,
                    'unit_price' => $menu->selling_price,
                    'unit_hpp' => $menu->current_hpp,
                    'subtotal_price' => $lineSubtotal->value,
                    'notes' => $item['notes'] ?? null,
                ];
            }

            $discount = new Number(is_numeric($payload['discount_amount'] ?? null) ? (string) $payload['discount_amount'] : '0.00');
            if ($discount->compare('0') < 0 || $discount->compare($subtotal) > 0) {
                throw ValidationException::withMessages([
                    'discount_amount' => __('Diskon tidak boleh negatif atau melebihi subtotal pesanan.'),
                ]);
            }

            $finalAmount = $subtotal->sub($discount)->round(2);

            $dpAmount = new Number(is_numeric($payload['dp_amount'] ?? null) ? (string) $payload['dp_amount'] : '0.00');
            if ($dpAmount->compare('0') < 0) {
                throw ValidationException::withMessages([
                    'dp_amount' => __('Nominal uang muka (DP) tidak boleh negatif.'),
                ]);
            }

            if ($dpAmount->compare($finalAmount) > 0) {
                throw ValidationException::withMessages([
                    'dp_amount' => __('Nominal uang muka (DP) tidak boleh melebihi total tagihan pesanan.'),
                ]);
            }

            $newReceivable = $finalAmount->sub($dpAmount)->round(2);
            $currentBalance = new Number($customer->current_balance);
            $creditLimit = new Number($customer->credit_limit);
            $projectedBalance = $currentBalance->add($newReceivable)->round(2);

            if ($creditLimit->compare('0') > 0 && $projectedBalance->compare($creditLimit) > 0) {
                throw ValidationException::withMessages([
                    'credit_limit' => __('Tagihan baru (:new) melebihi batas limit kredit pelanggan (:limit). Saldo berjalan saat ini: :current.', [
                        'new' => 'Rp '.$this->formatRupiah($newReceivable->value),
                        'limit' => 'Rp '.$this->formatRupiah($creditLimit->value),
                        'current' => 'Rp '.$this->formatRupiah($currentBalance->value),
                    ]),
                ]);
            }

            $invoiceNumber = $this->documentNumberAction->execute(
                'INV-KTR',
                'orders',
                'invoice_number',
            );

            $paymentMethod = $payload['payment_method'] ?? PaymentMethod::TRANSFER;
            if (is_string($paymentMethod)) {
                $paymentMethod = PaymentMethod::tryFrom($paymentMethod) ?? PaymentMethod::TRANSFER;
            }

            $dpPaymentMethod = $payload['dp_payment_method'] ?? $paymentMethod;
            if (is_string($dpPaymentMethod)) {
                $dpPaymentMethod = PaymentMethod::tryFrom($dpPaymentMethod) ?? PaymentMethod::TRANSFER;
            }

            $initialPaymentStatus = PaymentStatus::UNPAID;
            if ($dpAmount->compare('0') > 0) {
                $initialPaymentStatus = $dpAmount->compare($finalAmount) >= 0
                    ? PaymentStatus::PAID
                    : PaymentStatus::PARTIAL;
            }

            $order = Order::query()->create([
                'invoice_number' => $invoiceNumber,
                'order_type' => OrderType::CATERING,
                'status' => OrderStatus::COMPLETED,
                'payment_status' => $initialPaymentStatus,
                'payment_method' => $paymentMethod,
                'subtotal' => $subtotal->round(2)->value,
                'discount_amount' => $discount->round(2)->value,
                'final_amount' => $finalAmount->value,
                'amount_paid' => '0.00',
                'change_due' => '0.00',
                'notes' => $payload['notes'] ?? null,
                'cashier_user_id' => $cashier->id,
            ]);

            $order->items()->createMany($lines);

            $rawPax = (string) $payload['total_pax'];
            if (! is_numeric($rawPax)) {
                throw ValidationException::withMessages([
                    'total_pax' => __('Total pax katering harus berupa angka.'),
                ]);
            }

            $totalPaxNumber = new Number($rawPax);

            $cateringOrder = CateringOrder::query()->create([
                'order_id' => $order->id,
                'customer_id' => $customer->id,
                'event_date' => $payload['event_date'],
                'delivery_time' => $payload['delivery_time'],
                'delivery_address' => $payload['delivery_address'],
                'total_pax' => $totalPaxNumber->round(2)->value,
                'dp_amount' => '0.00',
                'remaining_balance' => $finalAmount->value,
                'due_date' => $payload['due_date'] ?? null,
                'production_status' => ProductionStatus::PENDING,
            ]);

            $this->createKasbonEntryAction->execute($cashier, $customer, [
                'amount' => $finalAmount->value,
                'reference_number' => $order->invoice_number,
                'catering_order_id' => $cateringOrder->id,
                'notes' => __('Tagihan pesanan katering :inv', ['inv' => $order->invoice_number]),
                'net_receivable' => $newReceivable->value,
            ]);

            if ($dpAmount->compare('0') > 0) {
                $this->recordPaymentAction->execute($cashier, $customer, [
                    'amount' => $dpAmount->value,
                    'payment_method' => $dpPaymentMethod,
                    'catering_order_id' => $cateringOrder->id,
                    'notes' => __('Uang muka (DP) pesanan katering :inv', ['inv' => $order->invoice_number]),
                    'is_dp' => true,
                ]);
            }

            if ($payload['deduct_stock_now'] ?? true) {
                $this->deductStockForOrderAction->execute($order);
            }

            return $cateringOrder->refresh()->load(['order.items.menu', 'customer']);
        });
    }

    private function formatRupiah(string $value): string
    {
        if (! is_numeric($value)) {
            return $value;
        }

        $rounded = (new Number($value))->round(0)->value;
        $clean = ltrim($rounded, '-');
        $formatted = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', '.', $clean);

        return (str_starts_with($rounded, '-') ? '-' : '').$formatted;
    }
}
