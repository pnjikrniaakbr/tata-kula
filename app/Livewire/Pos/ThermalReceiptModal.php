<?php

declare(strict_types=1);

namespace App\Livewire\Pos;

use App\Enums\UserRole;
use App\Models\Order;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class ThermalReceiptModal extends Component
{
    public ?int $orderId = null;

    /**
     * Membuka struk untuk order tertentu lalu memberi sinyal cetak otomatis ke browser.
     */
    #[On('order-finalized')]
    public function open(int $orderId): void
    {
        $this->authorize('process-sales');

        $order = Order::query()->findOrFail($orderId);
        $user = $this->currentUser();

        abort_unless(
            $user->hasRole(UserRole::OWNER) || $order->cashier_user_id === $user->id,
            403,
        );

        $this->orderId = $order->id;

        $this->dispatch('receipt-ready');
    }

    public function close(): void
    {
        $this->orderId = null;
    }

    #[Computed]
    public function order(): ?Order
    {
        if ($this->orderId === null) {
            return null;
        }

        return Order::query()
            ->with(['items.menu', 'cashier'])
            ->find($this->orderId);
    }

    /**
     * Lebar kertas bawaan (mm) dari config; nilai di luar 58/80 dianggap 58.
     */
    public function defaultWidth(): int
    {
        $width = config('tatakula.receipt_width_mm');

        return $width === 80 ? 80 : 58;
    }

    public function render(): View
    {
        return view('livewire.pos.thermal-receipt-modal');
    }

    private function currentUser(): User
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
