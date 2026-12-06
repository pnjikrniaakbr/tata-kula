<?php

declare(strict_types=1);

namespace App\Livewire\Ledger;

use App\Actions\Ledger\CreateCustomerAction;
use App\Actions\Ledger\RecordManualKasbonAction;
use App\Models\Customer;
use App\Models\ReceivableLedger;
use App\Models\User;
use Carbon\CarbonImmutable;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Buku Besar Piutang & Kasbon')]
class CustomerLedgerIndex extends Component
{
    /** Plafon awal pelanggan baru; hanya owner yang boleh mengubahnya. */
    public const DEFAULT_CREDIT_LIMIT = '500000';

    #[Url(as: 'q')]
    public string $search = '';

    /** Filter daftar debitur: all, unpaid, paid. */
    #[Url(as: 'status')]
    public string $filter = 'all';

    public ?int $selectedCustomerId = null;

    public string $newCreditLimit = '';

    public string $customerName = '';

    public string $customerCompany = '';

    public string $customerPhone = '';

    public string $customerAddress = '';

    public string $customerCreditLimit = self::DEFAULT_CREDIT_LIMIT;

    public string $kasbonAmount = '';

    public string $kasbonNotes = '';

    public string $kasbonDate = '';

    public ?int $detailEntryId = null;

    public function mount(): void
    {
        $this->authorize('manage-receivables');
    }

    public function setFilter(string $filter): void
    {
        $this->filter = in_array($filter, ['all', 'unpaid', 'paid'], true) ? $filter : 'all';
        unset($this->customers);
    }

    public function selectCustomer(int $id): void
    {
        $this->selectedCustomerId = $id;
    }

    public function clearSelectedCustomer(): void
    {
        $this->selectedCustomerId = null;
    }

    public function openCreditLimitModal(int $id): void
    {
        $this->authorize('configure-credit-limit');

        $customer = Customer::query()->findOrFail($id);
        $this->selectedCustomerId = $customer->id;
        $this->newCreditLimit = (string) (float) $customer->credit_limit;
        $this->resetValidation();

        Flux::modal('credit-limit-modal')->show();
    }

    public function saveCreditLimit(): void
    {
        $this->authorize('configure-credit-limit');

        $this->validate([
            'newCreditLimit' => ['required', 'numeric', 'min:0'],
        ]);

        if ($this->selectedCustomerId === null) {
            return;
        }

        $customer = Customer::query()->findOrFail($this->selectedCustomerId);
        $customer->update([
            'credit_limit' => $this->newCreditLimit,
        ]);

        unset($this->overallSummary);

        $this->dispatch('notify', type: 'success', message: __('Limit kredit pelanggan :name berhasil diperbarui.', ['name' => $customer->name]));
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        Flux::modal('credit-limit-modal')->close();
    }

    public function openCustomerModal(): void
    {
        $this->authorize('manage-receivables');

        $this->reset(['customerName', 'customerCompany', 'customerPhone', 'customerAddress']);
        $this->customerCreditLimit = self::DEFAULT_CREDIT_LIMIT;
        $this->resetValidation();

        Flux::modal('customer-modal')->show();
    }

    public function saveCustomer(CreateCustomerAction $action): void
    {
        $this->authorize('manage-receivables');

        $this->validate([
            'customerName' => ['required', 'string', 'max:150'],
            'customerCompany' => ['nullable', 'string', 'max:150'],
            'customerPhone' => ['required', 'string', 'max:30'],
            'customerAddress' => ['nullable', 'string', 'max:500'],
            'customerCreditLimit' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
        ]);

        $limit = auth()->user()?->can('configure-credit-limit')
            ? $this->customerCreditLimit
            : self::DEFAULT_CREDIT_LIMIT;

        $customer = $action->execute([
            'name' => $this->customerName,
            'company_name' => $this->customerCompany ?: null,
            'phone_whatsapp' => $this->customerPhone,
            'address' => $this->customerAddress ?: null,
            'credit_limit' => $limit,
        ]);

        $this->selectedCustomerId = $customer->id;
        unset($this->customers, $this->statusCounts, $this->overallSummary);

        $this->dispatch('notify', type: 'success', message: __('Pelanggan :name ditambahkan.', ['name' => $customer->name]));
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        Flux::modal('customer-modal')->close();
    }

    public function openKasbonModal(int $id): void
    {
        $this->authorize('manage-receivables');

        $this->selectedCustomerId = Customer::query()->findOrFail($id)->id;
        $this->kasbonAmount = '';
        $this->kasbonNotes = '';
        $this->kasbonDate = now()->toDateString();
        $this->resetValidation();

        Flux::modal('kasbon-modal')->show();
    }

    public function saveKasbon(RecordManualKasbonAction $action): void
    {
        $this->authorize('manage-receivables');

        $this->validate([
            'kasbonAmount' => ['required', 'numeric', 'min:1'],
            'kasbonNotes' => ['required', 'string', 'max:500'],
            'kasbonDate' => ['required', 'date', 'before_or_equal:today'],
        ]);

        $customer = Customer::query()->findOrFail((int) $this->selectedCustomerId);

        /** @var User $user */
        $user = auth()->user();

        $action->execute(
            $user,
            $customer,
            $this->kasbonAmount,
            $this->kasbonNotes,
            CarbonImmutable::parse($this->kasbonDate)->setTimeFrom(now()),
        );

        unset($this->customers, $this->statusCounts, $this->overallSummary, $this->recentLedgerEntries);

        $this->dispatch('notify', type: 'success', message: __('Kasbon :name dicatat.', ['name' => $customer->name]));
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        Flux::modal('kasbon-modal')->close();
    }

    public function openDetail(int $entryId): void
    {
        $this->authorize('manage-receivables');

        $query = ReceivableLedger::query();
        if ($this->selectedCustomerId !== null) {
            $query->where('customer_id', $this->selectedCustomerId);
        }

        $this->detailEntryId = $query->findOrFail($entryId)->id;

        Flux::modal('ledger-detail-modal')->show();
    }

    public function openPaymentModal(int $customerId, ?int $cateringOrderId = null): void
    {
        $this->authorize('manage-receivables');
        $this->dispatch('open-payment-modal', customerId: $customerId, cateringOrderId: $cateringOrderId);
    }

    #[On('payment-recorded')]
    public function refreshLedger(): void
    {
        unset($this->customers, $this->statusCounts, $this->overallSummary, $this->recentLedgerEntries);
    }

    /**
     * Jumlah debitur per status pada hasil pencarian saat ini.
     *
     * @return array{all: int, unpaid: int, paid: int}
     */
    #[Computed]
    public function statusCounts(): array
    {
        return [
            'all' => $this->searchQuery()->count(),
            'unpaid' => $this->searchQuery()->where('current_balance', '>', 0)->count(),
            'paid' => $this->searchQuery()->where('current_balance', '<=', 0)->count(),
        ];
    }

    /**
     * @return Collection<int, Customer>
     */
    #[Computed]
    public function customers(): Collection
    {
        return $this->searchQuery()
            ->when($this->filter === 'unpaid', fn (Builder $query) => $query->where('current_balance', '>', 0))
            ->when($this->filter === 'paid', fn (Builder $query) => $query->where('current_balance', '<=', 0))
            ->orderByDesc('current_balance')
            ->orderBy('name')
            ->get();
    }

    /**
     * @return array{
     *     total_receivables: numeric-string,
     *     total_credit_limit: numeric-string,
     *     remaining_credit_limit: numeric-string,
     *     is_over_limit: bool,
     *     unpaid_customers_count: int,
     *     total_customers_count: int
     * }
     */
    #[Computed]
    public function overallSummary(): array
    {
        $totalReceivables = bcadd((string) (Customer::query()->where('is_active', true)->sum('current_balance')), '0', 2);
        $totalCreditLimit = bcadd((string) (Customer::query()->sum('credit_limit')), '0', 2);

        $remainingLimit = bccomp($totalCreditLimit, $totalReceivables, 2) > 0
            ? bcsub($totalCreditLimit, $totalReceivables, 2)
            : '0.00';

        return [
            'total_receivables' => $totalReceivables,
            'total_credit_limit' => $totalCreditLimit,
            'remaining_credit_limit' => $remainingLimit,
            'is_over_limit' => bccomp($totalReceivables, $totalCreditLimit, 2) > 0,
            'unpaid_customers_count' => Customer::query()->where('is_active', true)->where('current_balance', '>', 0)->count(),
            'total_customers_count' => Customer::query()->count(),
        ];
    }

    /**
     * @return Collection<int, ReceivableLedger>
     */
    #[Computed]
    public function recentLedgerEntries(): Collection
    {
        return ReceivableLedger::query()
            ->with(['customer', 'recordedBy'])
            ->orderByDesc('id')
            ->limit(10)
            ->get();
    }

    /**
     * @return Builder<Customer>
     */
    private function searchQuery(): Builder
    {
        return Customer::query()->when($this->search !== '', function (Builder $query): void {
            $query->where(function (Builder $inner): void {
                $inner->where('name', 'ilike', '%'.$this->search.'%')
                    ->orWhere('company_name', 'ilike', '%'.$this->search.'%')
                    ->orWhere('code', 'ilike', '%'.$this->search.'%');
            });
        });
    }

    public function render(): View
    {
        $selectedCustomer = $this->selectedCustomerId
            ? Customer::query()->find($this->selectedCustomerId)
            : null;

        $ledgerEntries = $selectedCustomer
            ? $selectedCustomer->ledgerEntries()->with(['recordedBy', 'cateringOrder.order', 'payments'])->orderByDesc('id')->get()
            : collect();

        $detailEntry = $this->detailEntryId
            ? ReceivableLedger::query()
                ->with(['customer', 'recordedBy', 'payments', 'cateringOrder.order.items.menu'])
                ->find($this->detailEntryId)
            : null;

        return view('livewire.ledger.customer-ledger-index', [
            'selectedCustomer' => $selectedCustomer,
            'ledgerEntries' => $ledgerEntries,
            'detailEntry' => $detailEntry,
        ]);
    }
}
