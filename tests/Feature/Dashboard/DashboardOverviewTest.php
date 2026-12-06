<?php

declare(strict_types=1);

use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\ProductionStatus;
use App\Livewire\Dashboard\DashboardOverview;
use App\Models\CateringOrder;
use App\Models\Customer;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\RawMaterial;
use App\Models\User;
use Carbon\CarbonImmutable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
});

/**
 * Helper pembuat order khusus pengujian dasbor.
 *
 * @param  numeric-string  $price
 * @param  numeric-string  $hpp
 * @param  numeric-string  $qty
 */
function makeDashboardOrder(
    string $createdAt,
    string $price,
    string $hpp,
    string $qty = '1.00',
    OrderStatus $status = OrderStatus::COMPLETED,
    OrderType $type = OrderType::DINE_IN,
    ?User $cashier = null,
    ?Menu $menu = null
): Order {
    $total = (string) bcmul($price, $qty, 2);

    $order = Order::factory()->create([
        'status' => $status,
        'order_type' => $type,
        'subtotal' => $total,
        'final_amount' => $total,
        'amount_paid' => $total,
        'cashier_user_id' => ($cashier ?? User::factory()->cashier()->create())->id,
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

it('merender komponen dasbor untuk owner dengan seluruh kartu finansial dan operasional', function (): void {
    $owner = User::factory()->owner()->create(['name' => 'Pak Elan']);

    makeDashboardOrder('2026-11-15 09:00:00', '25000.00', '15000.00', '2.00'); // omzet 50.000, laba 20.000

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Selamat datang, Pak Elan')
        ->assertSee('Pemilik')
        ->assertSee('data-test="financial-kpi-cards"', false)
        ->assertSee('data-test="operational-kpi-cards"', false)
        ->assertSee('data-test="sales-trend-chart-widget"', false)
        ->assertSee('data-test="top-selling-menus-widget"', false)
        ->assertSee('data-test="today-catering-schedule-panel"', false)
        ->assertSee('data-test="period-filter"', false)
        ->assertSee('data-test="revenue-sub-info"', false)
        ->assertSee('transaksi')
        ->assertSee('Rata-rata')
        ->assertSee('Rp 50.000')
        ->assertSee('Rp 30.000')
        ->assertSee('Rp 20.000')
        ->assertSee('40.00%');
});

it('memperbarui metrik finansial secara akurat saat filter periode berubah', function (): void {
    $owner = User::factory()->owner()->create();

    // Order hari ini: omzet 20.000
    makeDashboardOrder('2026-11-15 09:00:00', '20000.00', '10000.00');
    // Order kemarin (masih dalam minggu ini & bulan ini): omzet 30.000
    makeDashboardOrder('2026-11-14 09:00:00', '30000.00', '15000.00');
    // Order awal bulan (masih bulan ini, di luar minggu ini): omzet 50.000
    makeDashboardOrder('2026-11-02 09:00:00', '50000.00', '25000.00');
    // Order bulan lalu: omzet 100.000
    makeDashboardOrder('2026-10-25 09:00:00', '100000.00', '50000.00');

    $component = Livewire::actingAs($owner)->test(DashboardOverview::class);

    // Default 'today': omzet 20.000
    $component->assertSee('Rp 20.000');
    expect($component->instance()->summary['revenue'])->toBe('20000.00')
        ->and($component->instance()->periodTransactionStats['transaction_count'])->toBe(1)
        ->and($component->instance()->periodTransactionStats['average_amount'])->toBe('20000.00');

    // Beralih ke 'week': omzet 50.000 (hari ini + kemarin)
    $component->call('setPeriod', 'week')
        ->assertSee('Rp 50.000');
    expect($component->instance()->periodTransactionStats['transaction_count'])->toBe(2)
        ->and($component->instance()->periodTransactionStats['average_amount'])->toBe('25000.00');

    // Beralih ke 'month': omzet 100.000 (20k + 30k + 50k)
    $component->call('setPeriod', 'month')
        ->assertSee('Rp 100.000');
    expect($component->instance()->periodTransactionStats['transaction_count'])->toBe(3);

    // Custom date range: 2026-10-01 s/d 2026-10-31
    $component->call('setPeriod', 'custom')
        ->set('customStartDate', '2026-10-01')
        ->set('customEndDate', '2026-10-31')
        ->assertSee('Rp 100.000');
    expect($component->instance()->periodTransactionStats['transaction_count'])->toBe(1)
        ->and($component->instance()->periodTransactionStats['average_amount'])->toBe('100000.00');
});

it('memvalidasi rentang tanggal kustom ketika tanggal akhir sebelum tanggal awal', function (): void {
    $owner = User::factory()->owner()->create();

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->call('setPeriod', 'custom')
        ->set('customStartDate', '2026-11-15')
        ->set('customEndDate', '2026-11-10')
        ->assertHasErrors(['customEndDate' => 'after_or_equal']);
});

it('mengisolasi metrik finansial sensitif agar tidak bocor ke peran kasir', function (): void {
    $cashier = User::factory()->cashier()->create(['name' => 'Siti Kasir']);

    // Transaksi milik kasir ini: omzet 35.000, hpp 20.000, laba 15.000
    makeDashboardOrder(
        '2026-11-15 09:00:00',
        '35000.00',
        '20000.00',
        '1.00',
        OrderStatus::COMPLETED,
        OrderType::DINE_IN,
        $cashier
    );

    // Ada piutang aktif
    Customer::factory()->create(['current_balance' => '7500000.00']);

    Livewire::actingAs($cashier)
        ->test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Selamat datang, Siti Kasir')
        ->assertSee('Kasir')
        ->assertSee('data-test="cashier-operational-view"', false)
        ->assertSee('data-test="cashier-kpi-cards"', false)
        ->assertSee('data-test="cashier-revenue"', false)
        ->assertSee('Rp 35.000')
        // Metrik finansial sensitif DILARANG tampil di layar kasir
        ->assertDontSee('data-test="financial-kpi-cards"', false)
        ->assertDontSee('data-test="operational-kpi-cards"', false)
        ->assertDontSee('data-test="sales-trend-chart-widget"', false)
        ->assertDontSee('data-test="kpi-cogs"', false)
        ->assertDontSee('data-test="kpi-gross-profit"', false)
        ->assertDontSee('data-test="kpi-receivables"', false)
        ->assertDontSee('data-test="period-filter"', false)
        ->assertDontSee('HPP Riil')
        ->assertDontSee('Laba Kotor')
        ->assertDontSee('Total Piutang Berjalan')
        ->assertDontSee('Rp 7.500.000');
});

it('mengisolasi metrik finansial sensitif agar tidak bocor ke peran kitchen', function (): void {
    $kitchen = User::factory()->kitchen()->create(['name' => 'Chef Budi']);

    makeDashboardOrder('2026-11-15 09:00:00', '80000.00', '40000.00');
    Customer::factory()->create(['current_balance' => '5000000.00']);

    // Buat pesanan katering untuk antrean produksi
    $order = CateringOrder::factory()->create([
        'event_date' => '2026-11-16',
        'production_status' => ProductionStatus::PREPARING,
        'total_pax' => '100.00',
    ]);

    // Buat bahan kritis
    $low = RawMaterial::factory()->create([
        'name' => 'Daging Sapi Has',
        'current_stock' => '2.00',
        'min_stock' => '10.00',
    ]);

    Livewire::actingAs($kitchen)
        ->test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('Selamat datang, Chef Budi')
        ->assertSee('Dapur')
        ->assertSee('data-test="kitchen-operational-view"', false)
        ->assertSee('data-test="kitchen-production-queue"', false)
        ->assertSee('data-test="kitchen-critical-stock"', false)
        ->assertSee($order->customer->name)
        ->assertSee('100 pax')
        ->assertSee('Daging Sapi Has')
        // Finansial dilarang untuk kitchen
        ->assertDontSee('data-test="financial-kpi-cards"', false)
        ->assertDontSee('data-test="operational-kpi-cards"', false)
        ->assertDontSee('data-test="sales-trend-chart-widget"', false)
        ->assertDontSee('data-test="kpi-revenue"', false)
        ->assertDontSee('data-test="kpi-cogs"', false)
        ->assertDontSee('data-test="kpi-gross-profit"', false)
        ->assertDontSee('data-test="kpi-receivables"', false)
        ->assertDontSee('data-test="period-filter"', false)
        ->assertDontSee('HPP Riil')
        ->assertDontSee('Laba Kotor')
        ->assertDontSee('Total Piutang Berjalan')
        ->assertDontSee('Rp 80.000')
        ->assertDontSee('Rp 5.000.000');
});

it('mengintegrasikan widget grafik penjualan 30 hari dengan kanvas chart.js', function (): void {
    $owner = User::factory()->owner()->create();

    makeDashboardOrder('2026-11-15 09:00:00', '50000.00', '25000.00');

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->assertOk()
        ->assertSee('data-test="sales-trend-chart-widget"', false)
        ->assertSee('data-test="sales-chart-canvas-wrapper"', false)
        ->assertSee('data-test="sales-chart-canvas"', false)
        ->assertSee('x-data="salesChart(', false);
});

it('mengintegrasikan komponen MarginAlertBadge untuk mendeteksi menu berisiko', function (): void {
    $owner = User::factory()->owner()->create();

    // Menu aman (margin 50%)
    Menu::factory()->create(['name' => 'Ayam Penyet Sehat', 'selling_price' => '20000.00', 'current_hpp' => '10000.00']);
    // Menu bahaya (margin 10% < 20%)
    Menu::factory()->create(['name' => 'Sop Iga Spesial', 'selling_price' => '30000.00', 'current_hpp' => '27000.00']);

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->assertOk()
        ->assertSeeLivewire('dashboard.margin-alert-badge');
});

it('dapat diakses melalui rute dashboard untuk seluruh pengguna terautentikasi', function (): void {
    $owner = User::factory()->owner()->create();
    $cashier = User::factory()->cashier()->create();
    $kitchen = User::factory()->kitchen()->create();

    $this->actingAs($owner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="dashboard-overview"', false);

    $this->actingAs($cashier)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="dashboard-overview"', false);

    $this->actingAs($kitchen)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="dashboard-overview"', false);
});

it('menerima hanya nilai yang diizinkan pada pengatur diagram dan filter transaksi', function (): void {
    $owner = User::factory()->owner()->create();

    Livewire::actingAs($owner)
        ->test(DashboardOverview::class)
        ->call('setTrendRange', '12m')
        ->assertSet('trendRange', '12m')
        ->call('setTrendRange', '999d')
        ->assertSet('trendRange', '12m')
        ->call('setDistributionMode', 'payment')
        ->assertSet('distributionMode', 'payment')
        ->call('setDistributionMode', 'hack')
        ->assertSet('distributionMode', 'payment')
        ->call('setTransactionsFilter', 'kasbon')
        ->assertSet('transactionsFilter', 'kasbon')
        ->call('setTransactionsFilter', 'x')
        ->assertSet('transactionsFilter', 'kasbon');
});

it('tidak membocorkan data diagram finansial baru ke kasir dan kitchen', function (): void {
    makeDashboardOrder('2026-11-15 09:00:00', '80000.00', '40000.00');

    foreach ([User::factory()->cashier()->create(), User::factory()->kitchen()->create()] as $user) {
        $component = Livewire::actingAs($user)->test(DashboardOverview::class);

        expect($component->instance()->trendChartSeries)->toBe([])
            ->and($component->instance()->topMenus)->toBe([])
            ->and($component->instance()->cashFlowSeries)->toBe([])
            ->and($component->instance()->inventoryValuation)->toBeNull()
            ->and($component->instance()->salesDistribution)->toBeNull()
            ->and($component->instance()->recentTransactions)->toHaveCount(0);

        $component->assertDontSee('data-test="top-selling-menus-widget"', false);
    }
});
