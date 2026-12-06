<?php

declare(strict_types=1);

use App\Actions\Dashboard\BuildCashFlowSeriesAction;
use App\Actions\Dashboard\BuildInventoryValuationAction;
use App\Actions\Dashboard\BuildKpiTrendAction;
use App\Actions\Dashboard\BuildRecentTransactionsAction;
use App\Actions\Dashboard\BuildSalesDistributionAction;
use App\Actions\Dashboard\BuildTopMenusAction;
use App\Enums\MenuCategory;
use App\Enums\OrderStatus;
use App\Enums\OrderType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Menu;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Procurement;
use App\Models\RawMaterial;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
});

/**
 * @param  numeric-string  $price
 * @param  numeric-string  $hpp
 * @param  numeric-string  $qty
 */
function analyticsOrder(
    string $createdAt,
    string $price,
    string $hpp,
    string $qty = '1.00',
    ?Menu $menu = null,
    PaymentMethod $method = PaymentMethod::CASH,
    OrderType $type = OrderType::DINE_IN,
    PaymentStatus $paymentStatus = PaymentStatus::PAID,
    OrderStatus $status = OrderStatus::COMPLETED,
): Order {
    $total = (string) bcmul($price, $qty, 2);

    $order = Order::factory()->create([
        'status' => $status,
        'order_type' => $type,
        'payment_method' => $method,
        'payment_status' => $paymentStatus,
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

it('mendistribusikan penjualan per kategori menu dan metode bayar dengan persentase', function (): void {
    $food = Menu::factory()->category(MenuCategory::MAKANAN)->create();
    $drink = Menu::factory()->category(MenuCategory::MINUMAN)->create();

    analyticsOrder('2026-11-15 09:00:00', '30000.00', '10000.00', '1.00', $food, PaymentMethod::CASH);
    analyticsOrder('2026-11-15 10:00:00', '10000.00', '3000.00', '1.00', $drink, PaymentMethod::QRIS);
    analyticsOrder('2026-11-15 11:00:00', '99000.00', '3000.00', '1.00', $drink, PaymentMethod::QRIS, status: OrderStatus::CANCELLED);

    $result = resolve(BuildSalesDistributionAction::class)->execute(now()->startOfMonth(), now()->endOfMonth());

    expect($result['total_category'])->toBe('40000.00')
        ->and($result['by_category'][0]['key'])->toBe('makanan')
        ->and($result['by_category'][0]['label'])->toBe('Makanan')
        ->and($result['by_category'][0]['percent'])->toBe('75.0')
        ->and($result['by_category'][1]['percent'])->toBe('25.0')
        ->and($result['by_payment'][0]['key'])->toBe('CASH')
        ->and($result['by_payment'][1]['label'])->toBe('QRIS');
});

it('mengembalikan distribusi kosong tanpa pembagian nol', function (): void {
    $result = resolve(BuildSalesDistributionAction::class)->execute(now()->startOfDay(), now()->endOfDay());

    expect($result['by_category'])->toBe([])
        ->and($result['by_payment'])->toBe([])
        ->and($result['total_category'])->toBe('0.00');
});

it('menghitung arus kas 7 hari: pemasukan POS + kasbon versus belanja dapur', function (): void {
    analyticsOrder('2026-11-15 09:00:00', '50000.00', '20000.00');
    analyticsOrder('2026-11-15 09:30:00', '900000.00', '20000.00', '1.00', null, PaymentMethod::TRANSFER, OrderType::CATERING);
    Payment::factory()->create(['amount' => '200000.00', 'payment_date' => '2026-11-15 13:00:00']);
    Procurement::factory()->create(['total_amount' => '80000.00', 'purchase_date' => '2026-11-14']);

    $series = resolve(BuildCashFlowSeriesAction::class)->execute(now(), 7);

    expect($series)->toHaveCount(7)
        ->and($series[6]['income'])->toBe('250000.00')
        ->and($series[6]['expense'])->toBe('0.00')
        ->and($series[5]['expense'])->toBe('80000.00')
        ->and($series[0]['income'])->toBe('0.00');
});

it('menghitung nilai inventaris berdasarkan satuan beli dan mengabaikan stok minus', function (): void {
    RawMaterial::factory()->create([
        'current_stock' => '2000.00', // 2 kg
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '40000.00',
    ]); // 80.000
    RawMaterial::factory()->create([
        'current_stock' => '-500.00',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '40000.00',
    ]); // 0
    RawMaterial::factory()->lowStock()->create([
        'current_stock' => '100.00',
        'conversion_factor' => '1000.0000',
        'current_purchase_price' => '10000.00',
    ]); // 1.000

    $result = resolve(BuildInventoryValuationAction::class)->execute();

    expect($result['total_value'])->toBe('81000.00')
        ->and($result['material_count'])->toBe(3)
        ->and($result['low_stock_count'])->toBe(2);
});

it('mengembalikan nilai inventaris nol saat belum ada bahan', function (): void {
    expect(resolve(BuildInventoryValuationAction::class)->execute()['total_value'])->toBe('0.00');
});

it('menghitung tren omzet terhadap periode sebelumnya dan sparkline 7 titik', function (): void {
    analyticsOrder('2026-11-14 09:00:00', '100000.00', '40000.00'); // periode sebelumnya
    analyticsOrder('2026-11-15 09:00:00', '150000.00', '60000.00'); // periode ini

    $trend = resolve(BuildKpiTrendAction::class)->execute(now()->startOfDay(), now()->endOfDay(), '150000.00');

    expect($trend['previous_revenue'])->toBe('100000.00')
        ->and($trend['revenue_change_percent'])->toBe('50.0')
        ->and($trend['sparkline'])->toHaveCount(7)
        ->and($trend['sparkline'][6])->toBe('150000.00');
});

it('mengembalikan perubahan null jika periode sebelumnya tanpa omzet', function (): void {
    $trend = resolve(BuildKpiTrendAction::class)->execute(now()->startOfDay(), now()->endOfDay(), '0.00');

    expect($trend['revenue_change_percent'])->toBeNull();
});

it('menyusun menu terlaris beserta margin realisasi', function (): void {
    $a = Menu::factory()->create(['name' => 'Ayam Bakar']);
    $b = Menu::factory()->create(['name' => 'Es Teh']);

    analyticsOrder('2026-11-15 09:00:00', '20000.00', '12000.00', '5.00', $a); // margin 40%
    analyticsOrder('2026-11-15 10:00:00', '5000.00', '1000.00', '2.00', $b); // margin 80%

    $top = resolve(BuildTopMenusAction::class)->execute(now()->startOfDay(), now()->endOfDay());

    expect($top)->toHaveCount(2)
        ->and($top[0]['menu_name'])->toBe('Ayam Bakar')
        ->and($top[0]['total_quantity'])->toBe('5.00')
        ->and($top[0]['margin_percent'])->toBe('40.0')
        ->and($top[1]['margin_percent'])->toBe('80.0');
});

it('memfilter transaksi terkini berdasarkan jenis', function (): void {
    analyticsOrder('2026-11-15 09:00:00', '10000.00', '4000.00');
    analyticsOrder('2026-11-15 10:00:00', '500000.00', '100000.00', '1.00', null, PaymentMethod::TRANSFER, OrderType::CATERING, PaymentStatus::UNPAID);
    analyticsOrder('2026-11-15 11:00:00', '700000.00', '100000.00', '1.00', null, PaymentMethod::TRANSFER, OrderType::CATERING, PaymentStatus::PAID);

    $action = resolve(BuildRecentTransactionsAction::class);

    expect($action->execute('all'))->toHaveCount(3)
        ->and($action->execute('pos'))->toHaveCount(1)
        ->and($action->execute('catering'))->toHaveCount(2)
        ->and($action->execute('kasbon'))->toHaveCount(1)
        ->and($action->execute('all', 2))->toHaveCount(2);
});
