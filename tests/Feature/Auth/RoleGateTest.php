<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

/**
 * Matriks RBAC (ARCHITECTURE section 7.1): gate => hasil per peran.
 *
 * @return array<string, array{string, array<string, bool>}>
 */
function gateMatrix(): array
{
    return [
        'view-financials' => ['view-financials', ['owner' => true, 'cashier' => false, 'kitchen' => false]],
        'process-sales' => ['process-sales', ['owner' => true, 'cashier' => true, 'kitchen' => false]],
        'view-pos' => ['view-pos', ['owner' => true, 'cashier' => true, 'kitchen' => true]],
        'manage-catering' => ['manage-catering', ['owner' => true, 'cashier' => true, 'kitchen' => false]],
        'view-catering' => ['view-catering', ['owner' => true, 'cashier' => true, 'kitchen' => true]],
        'manage-receivables' => ['manage-receivables', ['owner' => true, 'cashier' => true, 'kitchen' => false]],
        'configure-credit-limit' => ['configure-credit-limit', ['owner' => true, 'cashier' => false, 'kitchen' => false]],
        'manage-recipes' => ['manage-recipes', ['owner' => true, 'cashier' => false, 'kitchen' => true]],
        'manage-procurement' => ['manage-procurement', ['owner' => true, 'cashier' => false, 'kitchen' => true]],
        'manage-staff' => ['manage-staff', ['owner' => true, 'cashier' => false, 'kitchen' => false]],
        'export-reports' => ['export-reports', ['owner' => true, 'cashier' => false, 'kitchen' => false]],
    ];
}

it('menerapkan matriks gate per peran', function (string $gate, array $expected): void {
    foreach (UserRole::cases() as $role) {
        $user = User::factory()->make(['role' => $role]);

        expect(Gate::forUser($user)->allows($gate))
            ->toBe($expected[$role->value], "{$gate} untuk {$role->value}");
    }
})->with(gateMatrix());

it('mendefinisikan tepat sebelas gate dan semuanya terdaftar', function (): void {
    expect(gateMatrix())->toHaveCount(11);

    foreach (array_keys(gateMatrix()) as $gate) {
        expect(Gate::has($gate))->toBeTrue();
    }
});

it('menolak gate untuk tamu', function (): void {
    expect(Gate::allows('view-pos'))->toBeFalse();
});

it('mengembalikan route beranda dashboard untuk setiap peran', function (): void {
    foreach (UserRole::cases() as $role) {
        expect($role->homeRouteName())->toBe('dashboard');
    }
});

it('menampilkan navigasi sidebar sesuai gate peran pada dashboard', function (): void {
    $this->actingAs(User::factory()->owner()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="nav-staff"', false)
        ->assertSee('data-test="nav-ledger"', false)
        ->assertSee('data-test="nav-pos"', false);

    $this->actingAs(User::factory()->cashier()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="nav-pos"', false)
        ->assertSee('data-test="nav-ledger"', false)
        ->assertDontSee('data-test="nav-staff"', false)
        ->assertDontSee('data-test="nav-inventory"', false);

    $this->actingAs(User::factory()->kitchen()->create())
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('data-test="nav-menus"', false)
        ->assertDontSee('data-test="nav-ledger"', false)
        ->assertDontSee('data-test="nav-staff"', false);
});
