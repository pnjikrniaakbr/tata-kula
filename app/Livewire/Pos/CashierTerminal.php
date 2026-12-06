<?php

declare(strict_types=1);

namespace App\Livewire\Pos;

use App\Actions\Pos\CalculateMenuAvailablePortionsAction;
use App\Actions\Pos\FinalizeOrderTransactionAction;
use App\Enums\MenuCategory;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Models\Menu;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use BcMath\Number;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('POS Kasir Warung')]
class CashierTerminal extends Component
{
    public string $search = '';

    /**
     * Kategori menu yang dipilih. Kosong berarti semua menu aktif ditampilkan.
     *
     * @var list<string>
     */
    public array $selectedCategories = [];

    public string $orderType = 'DINE_IN';

    /**
     * @var array<int, array{
     *     menu_id: int,
     *     name: string,
     *     unit_price: numeric-string,
     *     quantity: int,
     *     notes: string,
     * }>
     */
    public array $cart = [];

    public string $discountAmount = '0';

    public string $paymentMethod = 'CASH';

    public string $amountPaid = '0';

    public string $orderNotes = '';

    public ?int $lastOrderId = null;

    public ?string $lastInvoiceNumber = null;

    public function mount(): void
    {
        $this->authorize('view-pos');
    }

    /**
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function menus(): Collection
    {
        return Menu::query()
            ->where('is_active', true)
            ->when($this->search !== '', function (Builder $query): void {
                $query->where('name', 'ilike', '%'.trim($this->search).'%');
            })
            ->when($this->selectedCategories !== [], function (Builder $query): void {
                $query->whereIn('category', $this->selectedCategories);
            })
            ->orderBy('name')
            ->get();
    }

    public function resetFilters(): void
    {
        $this->selectedCategories = [];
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
     * @return array<int, int|null>
     */
    #[Computed]
    public function availablePortions(): array
    {
        return resolve(CalculateMenuAvailablePortionsAction::class)->execute();
    }

    #[Computed]
    public function canProcessSales(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->can('process-sales');
    }

    public function addToCart(int $menuId): void
    {
        $this->authorize('process-sales');

        $menu = Menu::query()->where('is_active', true)->findOrFail($menuId);

        if (isset($this->cart[$menuId])) {
            $this->cart[$menuId]['quantity']++;
        } else {
            $this->cart[$menuId] = [
                'menu_id' => $menu->id,
                'name' => $menu->name,
                'unit_price' => $menu->selling_price,
                'quantity' => 1,
                'notes' => '',
            ];
        }
    }

    public function incrementQuantity(int $menuId): void
    {
        $this->authorize('process-sales');

        if (isset($this->cart[$menuId])) {
            $this->cart[$menuId]['quantity']++;
        }
    }

    public function decrementQuantity(int $menuId): void
    {
        $this->authorize('process-sales');

        if (! isset($this->cart[$menuId])) {
            return;
        }

        if ($this->cart[$menuId]['quantity'] <= 1) {
            unset($this->cart[$menuId]);
        } else {
            $this->cart[$menuId]['quantity']--;
        }
    }

    public function updateQuantity(int $menuId, int $quantity): void
    {
        $this->authorize('process-sales');

        if (! isset($this->cart[$menuId])) {
            return;
        }

        if ($quantity <= 0) {
            unset($this->cart[$menuId]);
        } else {
            $this->cart[$menuId]['quantity'] = $quantity;
        }
    }

    public function updateItemNotes(int $menuId, string $notes): void
    {
        $this->authorize('process-sales');

        if (isset($this->cart[$menuId])) {
            $this->cart[$menuId]['notes'] = $notes;
        }
    }

    public function removeFromCart(int $menuId): void
    {
        $this->authorize('process-sales');

        unset($this->cart[$menuId]);
    }

    public function resetCart(): void
    {
        $this->authorize('process-sales');

        $this->cart = [];
        $this->discountAmount = '0';
        $this->amountPaid = '0';
        $this->orderNotes = '';
    }

    public function cyclePaymentMethod(): void
    {
        $current = PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::CASH;
        $this->paymentMethod = $current->next()->value;
    }

    public function finalize(FinalizeOrderTransactionAction $action): void
    {
        $this->authorize('process-sales');

        $cashier = auth()->user();
        if (! $cashier instanceof User) {
            abort(401);
        }

        if ($this->cart === []) {
            throw ValidationException::withMessages(['cart' => __('Keranjang belanja masih kosong.')]);
        }

        $this->validate([
            'discountAmount' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
            'amountPaid' => ['nullable', 'regex:/^\d+(\.\d{1,2})?$/'],
        ]);

        $discount = new Number($this->numericOrZero($this->discountAmount));
        $paid = new Number($this->numericOrZero($this->amountPaid));

        $items = [];
        foreach ($this->cart as $item) {
            $items[] = [
                'menu_id' => $item['menu_id'],
                'quantity' => (string) $item['quantity'],
                'notes' => $item['notes'] !== '' ? $item['notes'] : null,
            ];
        }

        $orderType = OrderType::tryFrom($this->orderType) ?? OrderType::DINE_IN;
        $paymentMethod = PaymentMethod::tryFrom($this->paymentMethod) ?? PaymentMethod::CASH;

        $order = $action->execute($cashier, [
            'order_type' => $orderType,
            'items' => $items,
            'discount_amount' => $discount->value,
            'payment_method' => $paymentMethod,
            'amount_paid' => $paid->value,
            'notes' => $this->orderNotes !== '' ? $this->orderNotes : null,
        ]);

        $this->lastOrderId = $order->id;
        $this->lastInvoiceNumber = $order->invoice_number;

        $this->resetCart();

        $this->dispatch('order-finalized', orderId: $order->id, invoiceNumber: $order->invoice_number);

        Flux::toast(
            variant: 'success',
            text: __('Transaksi :invoice berhasil disimpan.', ['invoice' => $order->invoice_number]),
        );
    }

    public function reprint(): void
    {
        if ($this->lastOrderId === null || $this->lastInvoiceNumber === null) {
            Flux::toast(
                variant: 'warning',
                text: __('Belum ada transaksi sebelumnya untuk dicetak ulang.'),
            );

            return;
        }

        $this->dispatch('order-finalized', orderId: $this->lastOrderId, invoiceNumber: $this->lastInvoiceNumber);

        Flux::toast(
            variant: 'info',
            text: __('Mencetak ulang struk :invoice...', ['invoice' => $this->lastInvoiceNumber]),
        );
    }

    /**
     * @return numeric-string
     */
    private function numericOrZero(string $value): string
    {
        return is_numeric($value) ? $value : '0';
    }

    public function thumbnail(?string $imageUrl): ?string
    {
        if ($imageUrl === null || $imageUrl === '') {
            return null;
        }

        return resolve(MediaServiceInterface::class)
            ->transformUrl($imageUrl, MediaServiceInterface::PRESET_THUMBNAIL);
    }
}
