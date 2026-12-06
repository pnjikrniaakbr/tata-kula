<?php

declare(strict_types=1);

namespace App\Livewire\Catering;

use App\Actions\Catering\AdvanceProductionStatusAction;
use App\Actions\Catering\CreateCateringOrderAction;
use App\Enums\PaymentMethod;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\User;
use BcMath\Number;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Manajemen Pesanan Katering')]
class CateringOrderManager extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'status')]
    public string $productionStatus = '';

    #[Url(as: 'receivable')]
    public string $receivableStatus = '';

    public int|string $customerId = '';

    public string $eventDate = '';

    public string $deliveryTime = '11:00';

    public string $deliveryAddress = '';

    public int|string $totalPax = 10;

    public string $paymentScheme = 'TEMPO'; // TEMPO, DP, LUNAS

    public string $paymentMethod = 'TRANSFER';

    public string $dpAmount = '';

    public string $dpPaymentMethod = 'TRANSFER';

    public string $dueDate = '';

    public string $discountAmount = '0.00';

    public string $notes = '';

    /** @var array<int, array{menu_id: int|string, quantity: int|string, notes: string}> */
    public array $items = [];

    public function mount(): void
    {
        $this->authorize('view-catering');

        $this->eventDate = now()->addDay()->format('Y-m-d');
        $this->resetOrderForm();
    }

    public function resetOrderForm(): void
    {
        $this->customerId = '';
        $this->eventDate = now()->addDay()->format('Y-m-d');
        $this->deliveryTime = '11:00';
        $this->deliveryAddress = '';
        $this->totalPax = 10;
        $this->paymentScheme = 'TEMPO';
        $this->paymentMethod = 'TRANSFER';
        $this->dpAmount = '';
        $this->dpPaymentMethod = 'TRANSFER';
        $this->dueDate = now()->addDays(7)->format('Y-m-d');
        $this->discountAmount = '0.00';
        $this->notes = '';

        $firstMenuId = Menu::query()->where('is_active', true)->value('id');
        $this->items = [
            [
                'menu_id' => is_int($firstMenuId) ? $firstMenuId : '',
                'quantity' => 10,
                'notes' => '',
            ],
        ];

        $this->resetValidation();
    }

    public function openOrderModal(): void
    {
        $this->authorize('manage-catering');
        $this->resetOrderForm();
        Flux::modal('catering-order-modal')->show();
    }

    public function addItem(): void
    {
        $firstMenuId = Menu::query()->where('is_active', true)->value('id');
        $this->items[] = [
            'menu_id' => is_int($firstMenuId) ? $firstMenuId : '',
            'quantity' => (int) ($this->totalPax ?: 10),
            'notes' => '',
        ];
    }

    public function removeItem(int $index): void
    {
        if (count($this->items) > 1) {
            unset($this->items[$index]);
            $this->items = array_values($this->items);
        }
    }

    public function updatedCustomerId(): void
    {
        if (is_numeric($this->customerId)) {
            $customer = Customer::query()->find($this->customerId);
            if ($customer !== null && ! empty($customer->address)) {
                $this->deliveryAddress = $customer->address;
            }
        }
    }

    public function updatedTotalPax(): void
    {
        if (is_numeric($this->totalPax) && (int) $this->totalPax > 0) {
            foreach ($this->items as &$item) {
                if (empty($item['quantity']) || $item['quantity'] === 10) {
                    $item['quantity'] = (int) $this->totalPax;
                }
            }
        }
    }

    public function saveOrder(CreateCateringOrderAction $action): void
    {
        $this->authorize('manage-catering');

        $this->validate([
            'customerId' => ['required', 'exists:customers,id'],
            'eventDate' => ['required', 'date'],
            'deliveryTime' => ['required', 'string'],
            'deliveryAddress' => ['required', 'string', 'min:5'],
            'totalPax' => ['required', 'numeric', 'min:1'],
            'paymentScheme' => ['required', 'in:TEMPO,DP,LUNAS'],
            'paymentMethod' => ['required', 'in:CASH,TRANSFER,QRIS'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.menu_id' => ['required', 'exists:menus,id'],
            'items.*.quantity' => ['required', 'numeric', 'min:1'],
            'discountAmount' => ['nullable', 'numeric', 'min:0'],
            'dueDate' => ['nullable', 'date'],
        ]);

        $calculatedSubtotal = new Number('0.00');
        $menuIds = array_map(fn (array $i): int => (int) $i['menu_id'], $this->items);
        $menus = Menu::query()->whereIn('id', $menuIds)->get()->keyBy('id');

        foreach ($this->items as $item) {
            $menu = $menus->get((int) $item['menu_id']);
            $rawQty = (string) $item['quantity'];
            if ($menu !== null && is_numeric($rawQty)) {
                $qty = new Number($rawQty);
                $calculatedSubtotal = $calculatedSubtotal->add($qty->mul(new Number($menu->selling_price)));
            }
        }

        $discount = new Number(is_numeric($this->discountAmount) ? $this->discountAmount : '0.00');
        $finalAmount = $calculatedSubtotal->sub($discount)->round(2);

        $computedDp = match ($this->paymentScheme) {
            'LUNAS' => $finalAmount->value,
            'DP' => is_numeric($this->dpAmount) ? $this->dpAmount : '0.00',
            default => '0.00',
        };

        if ($this->paymentScheme === 'DP') {
            $dpNum = new Number($computedDp);
            if ($dpNum->compare('0') <= 0) {
                throw ValidationException::withMessages([
                    'dpAmount' => __('Nominal uang muka (DP) harus lebih besar dari nol.'),
                ]);
            }
            if ($dpNum->compare($finalAmount) >= 0) {
                throw ValidationException::withMessages([
                    'dpAmount' => __('Untuk pelunasan penuh, silakan pilih skema LUNAS.'),
                ]);
            }
        }

        /** @var User $currentUser */
        $currentUser = auth()->user();

        $action->execute($currentUser, [
            'customer_id' => (int) $this->customerId,
            'event_date' => $this->eventDate,
            'delivery_time' => $this->deliveryTime,
            'delivery_address' => $this->deliveryAddress,
            'total_pax' => (string) $this->totalPax,
            'items' => array_values(array_map(fn (array $item): array => [
                'menu_id' => (int) $item['menu_id'],
                'quantity' => (string) $item['quantity'],
                'notes' => $item['notes'] ?: null,
            ], $this->items)),
            'discount_amount' => $this->discountAmount ?: '0.00',
            'payment_method' => PaymentMethod::from($this->paymentMethod),
            'dp_amount' => $computedDp,
            'dp_payment_method' => PaymentMethod::from($this->dpPaymentMethod),
            'due_date' => $this->dueDate ?: null,
            'notes' => $this->notes ?: null,
            'deduct_stock_now' => false,
        ]);

        $this->dispatch('notify', type: 'success', message: __('Pesanan katering berhasil dibukukan.'));
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        Flux::modal('catering-order-modal')->close();
        $this->resetOrderForm();
    }

    public function advanceStatus(int $cateringOrderId, AdvanceProductionStatusAction $action): void
    {
        $this->authorize('view-catering');

        $cateringOrder = CateringOrder::query()->findOrFail($cateringOrderId);
        $nextStatus = match ($cateringOrder->production_status) {
            ProductionStatus::PENDING => ProductionStatus::PREPARING,
            ProductionStatus::PREPARING => ProductionStatus::DELIVERED,
            ProductionStatus::DELIVERED => null,
        };

        if ($nextStatus === null) {
            return;
        }

        $action->execute($cateringOrder, $nextStatus);

        $msg = $nextStatus === ProductionStatus::PREPARING
            ? __('Pesanan mulai dimasak di dapur. Bahan baku berhasil dipotong.')
            : __('Pesanan katering telah diantar.');

        $this->dispatch('notify', type: 'success', message: $msg);
    }

    public function openPaymentModalFor(int $customerId, int $cateringOrderId): void
    {
        $this->authorize('manage-receivables');
        $this->dispatch('open-payment-modal', customerId: $customerId, cateringOrderId: $cateringOrderId);
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return Customer::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function availableMenus(): Collection
    {
        return Menu::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }

    /**
     * @return LengthAwarePaginator<int, CateringOrder>
     */
    public function cateringOrders(): LengthAwarePaginator
    {
        return CateringOrder::query()
            ->with(['order.items.menu', 'customer'])
            ->when($this->search !== '', function (Builder $query): void {
                $query->whereHas('customer', function (Builder $cQuery): void {
                    $cQuery->where('name', 'ilike', '%'.$this->search.'%')
                        ->orWhere('company_name', 'ilike', '%'.$this->search.'%')
                        ->orWhere('phone_whatsapp', 'like', '%'.$this->search.'%');
                })->orWhereHas('order', function (Builder $oQuery): void {
                    $oQuery->where('invoice_number', 'ilike', '%'.$this->search.'%');
                });
            })
            ->when($this->productionStatus !== '', function (Builder $query): void {
                $query->where('production_status', $this->productionStatus);
            })
            ->when($this->receivableStatus !== '', function (Builder $query): void {
                match ($this->receivableStatus) {
                    'PAID' => $query->where('remaining_balance', '<=', 0),
                    'PARTIAL' => $query->where('remaining_balance', '>', 0)
                        ->where(function (Builder $q): void {
                            $q->where('dp_amount', '>', 0)
                                ->orWhereRaw('due_date is null or due_date >= CURRENT_DATE');
                        }),
                    'OVERDUE' => $query->where('remaining_balance', '>', 0)
                        ->where('due_date', '<', today()),
                    'UNPAID' => $query->where('remaining_balance', '>', 0)
                        ->where('dp_amount', '<=', 0)
                        ->where(function (Builder $q): void {
                            $q->whereNull('due_date')->orWhere('due_date', '>=', today());
                        }),
                    default => null,
                };
            })
            ->orderByDesc('event_date')
            ->orderBy('delivery_time')
            ->paginate(10);
    }

    public function render(): View
    {
        return view('livewire.catering.catering-order-manager', [
            'orders' => $this->cateringOrders(),
        ]);
    }
}
