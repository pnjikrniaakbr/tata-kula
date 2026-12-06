<?php

declare(strict_types=1);

namespace App\Actions\Dashboard;

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class BuildRecentTransactionsAction
{
    /**
     * Transaksi terkini. Filter: all | pos | catering | kasbon (order belum lunas).
     *
     * @return Collection<int, Order>
     */
    public function execute(string $filter = 'all', int $limit = 8): Collection
    {
        return Order::query()
            ->where('status', OrderStatus::COMPLETED)
            ->when($filter === 'pos', fn (Builder $q): Builder => $q->whereIn('order_type', [OrderType::DINE_IN, OrderType::TAKEAWAY]))
            ->when($filter === 'catering', fn (Builder $q): Builder => $q->where('order_type', OrderType::CATERING))
            ->when($filter === 'kasbon', fn (Builder $q): Builder => $q->whereIn('payment_status', [PaymentStatus::UNPAID, PaymentStatus::PARTIAL]))
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
