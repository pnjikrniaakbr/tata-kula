<?php

declare(strict_types=1);

namespace App\Livewire\Procurement;

use App\Models\Procurement;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Riwayat Pengadaan Belanja Dapur')]
class ProcurementIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public ?int $selectedProcurementId = null;

    public ?string $previewReceiptUrl = null;

    public function mount(): void
    {
        $this->authorize('manage-procurement');
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    /**
     * @return LengthAwarePaginator<int, Procurement>
     */
    #[Computed]
    public function procurements(): LengthAwarePaginator
    {
        return Procurement::query()
            ->with(['recordedBy', 'items.rawMaterial'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('invoice_code', 'ilike', $term)
                        ->orWhere('supplier_name', 'ilike', $term);
                });
            })
            ->latest('purchase_date')
            ->latest('id')
            ->paginate(15);
    }

    #[Computed]
    public function selectedProcurement(): ?Procurement
    {
        if ($this->selectedProcurementId === null) {
            return null;
        }

        return Procurement::query()
            ->with(['recordedBy', 'items.rawMaterial'])
            ->find($this->selectedProcurementId);
    }

    public function showDetail(int $procurementId): void
    {
        $this->selectedProcurementId = $procurementId;
        Flux::modal('procurement-detail-modal')->show();
    }

    public function showReceipt(string $url): void
    {
        $this->previewReceiptUrl = $url;
        Flux::modal('procurement-receipt-modal')->show();
    }

    public function render(): View
    {
        return view('livewire.procurement.procurement-index');
    }
}
