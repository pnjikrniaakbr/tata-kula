<?php

declare(strict_types=1);

namespace Tests\Feature\Hpp;

use App\Actions\Hpp\CalculateMenuMarginAction;
use App\Enums\MarginStatus;
use App\Models\Menu;

describe('margin percentage', function (): void {
    it('calculates gross margin from selling price and hpp', function (): void {
        $menu = Menu::factory()->make(['selling_price' => '20000.00', 'current_hpp' => '12000.00']);

        expect(app(CalculateMenuMarginAction::class)->marginPercentage($menu))->toBe('40.00');
    });

    it('returns negative margin when hpp exceeds the selling price', function (): void {
        $menu = Menu::factory()->make(['selling_price' => '10000.00', 'current_hpp' => '12500.00']);

        expect(app(CalculateMenuMarginAction::class)->marginPercentage($menu))->toBe('-25.00');
    });

    it('returns zero margin when selling price is zero', function (): void {
        $menu = Menu::factory()->make(['selling_price' => '0.00', 'current_hpp' => '5000.00']);

        expect(app(CalculateMenuMarginAction::class)->marginPercentage($menu))->toBe('0.00');
    });
});

describe('margin status', function (): void {
    it('maps margin to status using the menu target and the danger threshold', function (string $hpp, MarginStatus $expected): void {
        $menu = Menu::factory()->make([
            'selling_price' => '10000.00',
            'current_hpp' => $hpp,
            'target_margin_percentage' => '35.00',
        ]);

        expect(app(CalculateMenuMarginAction::class)->status($menu))->toBe($expected);
    })->with([
        'exactly target 35%' => ['6500.00', MarginStatus::SAFE],
        'above target' => ['5000.00', MarginStatus::SAFE],
        'just below target 34.99%' => ['6501.00', MarginStatus::WARNING],
        'exactly 20%' => ['8000.00', MarginStatus::WARNING],
        'just below 20% 19.99%' => ['8001.00', MarginStatus::DANGER],
        'negative' => ['12000.00', MarginStatus::DANGER],
    ]);

    it('treats a zero selling price as danger', function (): void {
        $menu = Menu::factory()->make(['selling_price' => '0.00', 'current_hpp' => '5000.00']);

        expect(app(CalculateMenuMarginAction::class)->status($menu))->toBe(MarginStatus::DANGER);
    });
});

describe('recommended price', function (): void {
    it('divides hpp by one minus the target margin', function (): void {
        $menu = Menu::factory()->make(['current_hpp' => '11495.00', 'target_margin_percentage' => '35.00']);

        // 11495 / 0.65 = 17684.6153... -> 17684.62
        expect(app(CalculateMenuMarginAction::class)->recommendedPrice($menu))->toBe('17684.62');
    });

    it('returns zero when hpp is zero', function (): void {
        $menu = Menu::factory()->make(['current_hpp' => '0.00']);

        expect(app(CalculateMenuMarginAction::class)->recommendedPrice($menu))->toBe('0.00');
    });

    it('returns zero when target margin is 100% or more', function (): void {
        $menu = Menu::factory()->make(['current_hpp' => '5000.00', 'target_margin_percentage' => '100.00']);

        expect(app(CalculateMenuMarginAction::class)->recommendedPrice($menu))->toBe('0.00');
    });
});
