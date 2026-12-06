<?php

declare(strict_types=1);

namespace App\Livewire\Dashboard;

use App\Enums\MarginStatus;
use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class MarginAlertBadge extends Component
{
    public bool $isOpen = false;

    public function mount(): void
    {
        abort_unless(Gate::any(['manage-recipes', 'view-financials']), 403);
    }

    /**
     * Menu aktif dengan margin di bawah target beserta jumlah per status.
     *
     * @return array{menus: Collection<int, Menu>, danger: int, warning: int, total: int}
     */
    #[Computed]
    public function alerts(): array
    {
        $menus = Menu::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->filter(fn (Menu $menu): bool => $menu->margin_status !== MarginStatus::SAFE)
            ->values();

        $danger = $menus->filter(fn (Menu $menu): bool => $menu->margin_status === MarginStatus::DANGER)->count();

        return [
            'menus' => new Collection($menus->all()),
            'danger' => $danger,
            'warning' => $menus->count() - $danger,
            'total' => $menus->count(),
        ];
    }

    #[On('menu-toggled')]
    public function refreshAlerts(): void
    {
        unset($this->alerts);
    }

    public function toggleList(): void
    {
        $this->isOpen = ! $this->isOpen;
    }
}
