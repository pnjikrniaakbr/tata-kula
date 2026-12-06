<?php

declare(strict_types=1);

use App\Actions\Dashboard\BuildDailySalesSeriesAction;
use App\Actions\Dashboard\BuildFinancialSummaryAction;
use App\Enums\OrderStatus;
use App\Enums\ProductionStatus;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
});

/**
 * Buat order beserta satu item dengan snapshot harga & HPP.
 *
 * @param  numeric-string  $price
 * @param  numeric-string  $hpp
 * @param  numeric-string  $qty
 */
function summaryOrder(string $createdAt, string $price, string $hpp, string $qty = '1.00', OrderStatus $status = OrderStatus::COMPLETED, ?Menu $menu = null): Order
{
    $total = (string) bcmul($price, $qty, 2);

    $order = Order::factory()->create([
        'status' => $status,
        'subtotal' => $total,
        'final_amount' => $total,
        'amount_paid' => $total,
        'created_at' => $createdAt,
    ]);

    OrderItem::factory()->create([
        'order_id' => $order->id,
        'menu_id' => ($menu ?? Menu::factory()->create())->id,
        'quantity' => $qty,
        'unit_price' => $price,
        'unit_hpp' => $hpp,
        'subtotal_price' => $total,
    ]);

    return $order;
}

it('menghitung omzet, hpp, laba kotor, dan margin dengan presisi untuk order COMPLETED', function (): void {
    summaryOrder('2026-11-15 09:00:00', '20000.00', '12000.00', '2.00'); // omzet 40.000, hpp 24.000
    summaryOrder('2026-11-15 10:00:00', '15000.00', '9000.00', '1.00'); // omzet 15.000, hpp 9.000

    $result = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay());

    expect($result['revenue'])->toBe('55000.00')
        ->and($result['cogs'])->toBe('33000.00')
        ->and($result['gross_profit'])->toBe('22000.00')
        ->and($result['gross_profit_margin_percent'])->toBe('40.00');
});

it('mengabaikan order CANCELLED dan DRAFT dari omzet dan hpp', function (): void {
    summaryOrder('2026-11-15 09:00:00', '10000.00', '6000.00');
    summaryOrder('2026-11-15 09:30:00', '99000.00', '50000.00', '1.00', OrderStatus::CANCELLED);
    summaryOrder('2026-11-15 09:45:00', '88000.00', '40000.00', '1.00', OrderStatus::DRAFT);

    $result = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay());

    expect($result['revenue'])->toBe('10000.00')
        ->and($result['cogs'])->toBe('6000.00')
        ->and($result['gross_profit'])->toBe('4000.00');
});

it('mengisolasi filter waktu hari ini versus bulan berjalan', function (): void {
    summaryOrder('2026-11-15 08:00:00', '10000.00', '4000.00'); // hari ini
    summaryOrder('2026-11-03 08:00:00', '30000.00', '10000.00'); // bulan ini, bukan hari ini
    summaryOrder('2026-10-31 23:59:00', '70000.00', '30000.00'); // bulan lalu

    $action = resolve(BuildFinancialSummaryAction::class);

    $today = $action->execute(now()->startOfDay(), now()->endOfDay());
    $month = $action->execute(now()->startOfMonth(), now()->endOfMonth());

    expect($today['revenue'])->toBe('10000.00')
        ->and($today['gross_profit'])->toBe('6000.00')
        ->and($month['revenue'])->toBe('40000.00')
        ->and($month['cogs'])->toBe('14000.00')
        ->and($month['gross_profit'])->toBe('26000.00')
        ->and($month['gross_profit_margin_percent'])->toBe('65.00');
});

it('mengembalikan nol dan margin 0.00 jika tidak ada transaksi', function (): void {
    $result = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay());

    expect($result['revenue'])->toBe('0.00')
        ->and($result['cogs'])->toBe('0.00')
        ->and($result['gross_profit'])->toBe('0.00')
        ->and($result['gross_profit_margin_percent'])->toBe('0.00')
        ->and($result['top_selling_menus'])->toBe([]);
});

it('mengagregasi piutang kasbon aktif dan debitur overdue', function (): void {
    $overdueDebtor = Customer::factory()->create(['current_balance' => '3000000.00']);
    $currentDebtor = Customer::factory()->create(['current_balance' => '1250000.50']);
    Customer::factory()->create(['current_balance' => '0.00']);
    Customer::factory()->inactive()->create(['current_balance' => '9000000.00']);

    CateringOrder::factory()->overdue()->create([
        'customer_id' => $overdueDebtor->id,
        'remaining_balance' => '3000000.00',
    ]);
    CateringOrder::factory()->create([
        'customer_id' => $currentDebtor->id,
        'remaining_balance' => '1250000.50',
        'due_date' => now()->addDays(10)->toDateString(),
    ]);

    $result = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfMonth(), now()->endOfMonth());

    expect($result['total_receivables'])->toBe('4250000.50')
        ->and($result['active_debtors_count'])->toBe(2)
        ->and($result['overdue_debtors_count'])->toBe(1);
});

it('mendeteksi bahan stok aman, menipis, dan habis', function (): void {
    RawMaterial::factory()->create(['current_stock' => '100.00', 'min_stock' => '20.00']);
    RawMaterial::factory()->create(['current_stock' => '100.00', 'min_stock' => '20.00']);
    $low = RawMaterial::factory()->create(['current_stock' => '20.00', 'min_stock' => '20.00']);
    $out = RawMaterial::factory()->create(['current_stock' => '0.00', 'min_stock' => '20.00']);

    $inventory = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay())['inventory_summary'];

    expect($inventory['safe_count'])->toBe(2)
        ->and($inventory['low_stock_count'])->toBe(1)
        ->and($inventory['out_of_stock_count'])->toBe(1)
        ->and($inventory['low_stock_materials']->pluck('id')->all())
        ->toContain($low->id, $out->id)
        ->toHaveCount(2);
});

it('menghitung jadwal katering hari ini dan produksi yang perlu disiapkan', function (): void {
    CateringOrder::factory()->create([
        'event_date' => now()->toDateString(),
        'production_status' => ProductionStatus::PENDING,
    ]);
    CateringOrder::factory()->create([
        'event_date' => now()->addDays(2)->toDateString(),
        'production_status' => ProductionStatus::PREPARING,
    ]);
    CateringOrder::factory()->create([
        'event_date' => now()->subDays(2)->toDateString(),
        'production_status' => ProductionStatus::DELIVERED,
    ]);

    $catering = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay())['upcoming_catering'];

    expect($catering['today_deliveries_count'])->toBe(1)
        ->and($catering['pending_production_count'])->toBe(2)
        ->and($catering['upcoming_orders'])->toHaveCount(2);
});

it('mengurutkan 5 menu terlaris berdasarkan kuantitas', function (): void {
    $menus = Menu::factory()->count(6)->create();

    foreach ($menus as $index => $menu) {
        summaryOrder('2026-11-15 09:00:00', '10000.00', '5000.00', (string) (($index + 1) * 2).'.00', OrderStatus::COMPLETED, $menu);
    }

    $top = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay())['top_selling_menus'];

    expect($top)->toHaveCount(5)
        ->and($top[0]['menu_id'])->toBe($menus[5]->id)
        ->and($top[0]['total_quantity'])->toBe('12.00')
        ->and($top[0]['total_revenue'])->toBe('120000.00')
        ->and($top[4]['menu_id'])->toBe($menus[1]->id);
});

it('menandai menu aktif berstatus margin kritis', function (): void {
    Menu::factory()->create(['selling_price' => '10000.00', 'current_hpp' => '5000.00']); // aman 50%
    Menu::factory()->create(['selling_price' => '10000.00', 'current_hpp' => '7500.00']); // waspada
    Menu::factory()->create(['selling_price' => '10000.00', 'current_hpp' => '9000.00']); // bahaya
    Menu::factory()->inactive()->create(['selling_price' => '10000.00', 'current_hpp' => '9500.00']);

    $result = resolve(BuildFinancialSummaryAction::class)
        ->execute(now()->startOfDay(), now()->endOfDay());

    expect($result['critical_margin_count'])->toBe(2);
});

it('menjalankan jumlah query tetap tanpa N+1 meski data bertambah', function (): void {
    $countQueries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        resolve(BuildFinancialSummaryAction::class)->execute(now()->startOfMonth(), now()->endOfMonth());
        $count = count(DB::getQueryLog());
        DB::disableQueryLog();

        return $count;
    };

    CateringOrder::factory()->create();
    summaryOrder('2026-11-15 09:00:00', '10000.00', '5000.00');
    $before = $countQueries();

    CateringOrder::factory()->count(4)->create();
    foreach (range(1, 4) as $i) {
        summaryOrder('2026-11-15 09:00:00', '10000.00', '5000.00');
    }
    $after = $countQueries();

    expect($after)->toBe($before);
});

it('menyusun seri 30 hari dengan hari kosong bernilai nol', function (): void {
    summaryOrder('2026-11-15 09:00:00', '20000.00', '8000.00', '2.00'); // hari ini
    summaryOrder('2026-11-10 09:00:00', '10000.00', '4000.00'); // 5 hari lalu
    summaryOrder('2026-10-10 09:00:00', '50000.00', '10000.00'); // di luar 30 hari
    summaryOrder('2026-11-12 09:00:00', '77000.00', '1000.00', '1.00', OrderStatus::CANCELLED);

    $series = resolve(BuildDailySalesSeriesAction::class)->execute(now());

    expect($series)->toHaveCount(30)
        ->and($series[0]['date'])->toBe('2026-10-17')
        ->and($series[29]['date'])->toBe('2026-11-15')
        ->and($series[29]['revenue'])->toBe('40000.00')
        ->and($series[29]['cogs'])->toBe('16000.00')
        ->and($series[29]['gross_profit'])->toBe('24000.00')
        ->and($series[29]['order_count'])->toBe(1)
        ->and($series[24]['date'])->toBe('2026-11-10')
        ->and($series[24]['revenue'])->toBe('10000.00')
        ->and($series[27]['revenue'])->toBe('0.00')
        ->and($series[27]['order_count'])->toBe(0)
        ->and($series[0]['revenue'])->toBe('0.00');
});
