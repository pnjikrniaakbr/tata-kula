<?php

declare(strict_types=1);

use App\Livewire\Dashboard\MarginAlertBadge;
use App\Models\Menu;
use App\Models\User;
use Livewire\Livewire;

/**
 * Buat menu dengan HPP dan harga jual tertentu (target margin 35%, ambang bahaya 20%).
 *
 * @param  numeric-string  $sellingPrice
 * @param  numeric-string  $hpp
 */
function menuWithMargin(string $sellingPrice, string $hpp, bool $active = true): Menu
{
    return Menu::factory()->create([
        'selling_price' => $sellingPrice,
        'current_hpp' => $hpp,
        'target_margin_percentage' => '35.00',
        'is_active' => $active,
    ]);
}

it('counts menus per margin status', function (): void {
    menuWithMargin('10000.00', '5000.00'); // 50% aman
    menuWithMargin('10000.00', '7500.00'); // 25% waspada
    menuWithMargin('10000.00', '7000.00'); // 30% waspada
    menuWithMargin('10000.00', '9000.00'); // 10% bahaya

    $component = Livewire::actingAs(User::factory()->owner()->create())
        ->test(MarginAlertBadge::class);

    expect($component->instance()->alerts()['danger'])->toBe(1)
        ->and($component->instance()->alerts()['warning'])->toBe(2)
        ->and($component->instance()->alerts()['total'])->toBe(3);
});

it('ignores inactive menus and safe menus', function (): void {
    menuWithMargin('10000.00', '9000.00', active: false);
    menuWithMargin('10000.00', '5000.00');

    $component = Livewire::actingAs(User::factory()->owner()->create())
        ->test(MarginAlertBadge::class);

    expect($component->instance()->alerts()['total'])->toBe(0);
    $component->assertSee('Semua menu aktif memiliki margin sehat.');
});

it('lists critical menus after toggling the list', function (): void {
    $danger = menuWithMargin('10000.00', '9000.00');
    $safe = menuWithMargin('10000.00', '5000.00');

    Livewire::actingAs(User::factory()->kitchen()->create())
        ->test(MarginAlertBadge::class)
        ->assertDontSee($danger->name)
        ->call('toggleList')
        ->assertSee($danger->name)
        ->assertDontSee($safe->name);
});

it('forbids cashier', function (): void {
    Livewire::actingAs(User::factory()->cashier()->create())
        ->test(MarginAlertBadge::class)
        ->assertForbidden();
});

it('shows on dashboard for owner and kitchen but not cashier', function (): void {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="margin-alert-badge"', false);

    $this->actingAs(User::factory()->kitchen()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="margin-alert-badge"', false);

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('data-test="margin-alert-badge"', false);
});

it('shows on menu catalog', function (): void {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('menus.index'))
        ->assertOk()
        ->assertSee('data-test="margin-alert-badge"', false);
});
