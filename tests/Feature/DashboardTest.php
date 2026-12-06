<?php

declare(strict_types=1);

use App\Models\User;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->owner()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

test('owner sees the staff management menu', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Manajemen Staf')
        ->assertSee('data-test="nav-staff"', false);
});

test('kitchen does not see the staff management menu', function () {
    $this->actingAs(User::factory()->kitchen()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Manajemen Staf')
        ->assertDontSee('data-test="nav-staff"', false);
});

test('cashier does not see the staff management menu', function () {
    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('pos'))
        ->assertOk()
        ->assertDontSee('Manajemen Staf');
});

test('layout shows the brand name and locks the dark theme', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('TataKula', false)
        ->assertSee('class="dark ', false)
        ->assertDontSee('tatakula_theme', false);
});

test('layout mounts the toast container', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('x-on:notify.window', false);
});

test('money component formats rupiah with monospaced tabular numbers', function () {
    $this->blade('<x-money :amount="$amount" />', ['amount' => '1250000.00'])
        ->assertSee('Rp 1.250.000', false)
        ->assertSee('font-mono tabular-nums', false);

    $this->blade('<x-money :amount="$amount" />', ['amount' => '0'])
        ->assertSee('Rp 0', false);

    $this->blade('<x-money :amount="$amount" />', ['amount' => '8360.50'])
        ->assertSee('Rp 8.361', false);
});

test('sidebar renders the mini-rail toggle, scrollable nav and logout', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="sidebar-toggle"', false)
        ->assertSee('tatakula_sidebar_open', false)
        ->assertSee('overflow-y-auto', false)
        ->assertSee('justify-start', false)
        ->assertDontSee('sidebar-tooltip', false)
        ->assertSee('data-test="logout-button"', false)
        ->assertDontSee('data-test="sidebar-show"', false);
});

test('mobile header renders hamburger toggle and two-tone brand wordmark without right side buttons', function () {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Tata', false)
        ->assertSee('Kula', false)
        ->assertSee('text-amber-500', false)
        ->assertDontSee('data-test="mobile-pos-shortcut"', false)
        ->assertDontSee('data-test="mobile-date-badge"', false)
        ->assertDontSee('data-test="pos-status-mobile"', false);
});

test('mobile sidebar has flush edges, scrollable nav, and anti-overflow profile card', function () {
    $user = User::factory()->owner()->create(['name' => 'Pemilik Elan Putra']);

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('max-lg:!m-0', false)
        ->assertSee('max-lg:!rounded-none', false)
        ->assertSee('overflow-y-auto', false)
        ->assertSee('min-w-0 flex-1 overflow-hidden', false)
        ->assertSee('Pemilik Elan Putra', false);
});
