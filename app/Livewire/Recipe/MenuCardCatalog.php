<?php

declare(strict_types=1);

namespace App\Livewire\Recipe;

use App\Enums\MenuCategory;
use App\Models\Menu;
use App\Services\Media\Contracts\MediaServiceInterface;
use Flux\Flux;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Katalog Menu & Margin')]
class MenuCardCatalog extends Component
{
    public string $search = '';

    public string $categoryFilter = '';

    public function mount(): void
    {
        $this->authorize('manage-recipes');
    }

    /**
     * @return Collection<int, Menu>
     */
    #[Computed]
    public function menus(): Collection
    {
        return Menu::query()
            ->when($this->search !== '', function (Builder $query): void {
                $query->where('name', 'ilike', '%'.trim($this->search).'%');
            })
            ->when($this->categoryFilter !== '', function (Builder $query): void {
                $query->where('category', $this->categoryFilter);
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * @return list<MenuCategory>
     */
    #[Computed]
    public function categories(): array
    {
        return MenuCategory::cases();
    }

    public function toggleActive(int $id): void
    {
        $this->authorize('manage-recipes');

        $menu = Menu::query()->findOrFail($id);
        $menu->update(['is_active' => ! $menu->is_active]);

        unset($this->menus);
        $this->dispatch('menu-toggled');

        Flux::toast(
            variant: 'success',
            text: $menu->is_active ? __('Menu diaktifkan.') : __('Menu dinonaktifkan.'),
        );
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
