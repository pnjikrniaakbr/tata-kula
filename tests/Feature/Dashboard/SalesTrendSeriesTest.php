<?php

declare(strict_types=1);

use App\Actions\Dashboard\BuildSalesTrendSeriesAction;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00'));
});

it('menyusun seri harian 7 hari dan 30 hari dengan nilai nol pada hari kosong', function (): void {
    $action = resolve(BuildSalesTrendSeriesAction::class);

    $sevenDays = $action->execute(now(), '7d');
    expect($sevenDays)->toHaveCount(7)
        ->and($sevenDays[6]['date'])->toBe('2026-11-15')
        ->and($sevenDays[0]['date'])->toBe('2026-11-09');

    $thirtyDays = $action->execute(now(), '30d');
    expect($thirtyDays)->toHaveCount(30)
        ->and($thirtyDays[29]['date'])->toBe('2026-11-15')
        ->and($thirtyDays[0]['date'])->toBe('2026-10-17');
});

it('menyusun seri 12 bulan dengan agregasi omzet dan hpp akurat', function (): void {
    $order = Order::factory()->create([
        'status' => OrderStatus::COMPLETED,
        'final_amount' => '75000.00',
        'created_at' => '2026-11-10 10:00:00',
    ]);
    OrderItem::factory()->create([
        'order_id' => $order->id,
        'quantity' => '1.00',
        'unit_price' => '75000.00',
        'unit_hpp' => '45000.00',
        'subtotal_price' => '75000.00',
    ]);

    $action = resolve(BuildSalesTrendSeriesAction::class);
    $monthly = $action->execute(now(), '12m');

    expect($monthly)->toHaveCount(12);

    $currentMonth = $monthly[11];
    expect($currentMonth['date'])->toBe('2026-11')
        ->and($currentMonth['revenue'])->toBe('75000.00')
        ->and($currentMonth['cogs'])->toBe('45000.00')
        ->and($currentMonth['gross_profit'])->toBe('30000.00');
});
