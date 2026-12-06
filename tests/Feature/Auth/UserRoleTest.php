<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\UserSeeder;

it('memberi peran kasir dan status aktif secara default', function (): void {
    $user = User::query()->create([
        'name' => 'Staf Baru',
        'email' => 'baru@example.com',
        'password' => 'password',
    ])->refresh();

    expect($user->role)->toBe(UserRole::CASHIER)
        ->and($user->is_active)->toBeTrue();
});

it('mengubah kolom role menjadi enum UserRole', function (): void {
    $user = User::factory()->owner()->create();

    expect($user->fresh()->role)->toBe(UserRole::OWNER)
        ->and($this->getConnection()->table('users')->where('id', $user->id)->value('role'))->toBe('owner');
});

it('memeriksa kepemilikan peran lewat hasRole', function (): void {
    $kitchen = User::factory()->kitchen()->create();

    expect($kitchen->hasRole(UserRole::KITCHEN))->toBeTrue()
        ->and($kitchen->hasRole(UserRole::OWNER, UserRole::KITCHEN))->toBeTrue()
        ->and($kitchen->hasRole(UserRole::OWNER, UserRole::CASHIER))->toBeFalse();
});

it('menyediakan state factory untuk setiap peran dan akun nonaktif', function (): void {
    expect(User::factory()->owner()->make()->role)->toBe(UserRole::OWNER)
        ->and(User::factory()->cashier()->make()->role)->toBe(UserRole::CASHIER)
        ->and(User::factory()->kitchen()->make()->role)->toBe(UserRole::KITCHEN)
        ->and(User::factory()->inactive()->make()->is_active)->toBeFalse();
});

it('membuat tiga akun awal dengan peran yang benar lewat UserSeeder', function (): void {
    $this->seed(UserSeeder::class);

    expect(User::query()->where('email', 'owner@elanputra.com')->firstOrFail()->role)->toBe(UserRole::OWNER)
        ->and(User::query()->where('email', 'kasir@elanputra.com')->firstOrFail()->role)->toBe(UserRole::CASHIER)
        ->and(User::query()->where('email', 'kitchen@elanputra.com')->firstOrFail()->role)->toBe(UserRole::KITCHEN)
        ->and(User::query()->whereNotNull('email_verified_at')->count())->toBe(3);
});

it('mengizinkan login dengan sandi bawaan seeder', function (): void {
    $this->seed(UserSeeder::class);

    $this->post(route('login.store'), [
        'email' => 'owner@elanputra.com',
        'password' => 'password',
    ])->assertSessionHasNoErrors();

    $this->assertAuthenticated();
});

it('mengembalikan avatar_url representatif sesuai peran', function (): void {
    $owner = User::factory()->owner()->make();
    $cashier = User::factory()->cashier()->make();
    $kitchen = User::factory()->kitchen()->make();

    expect($owner->avatar_url)->toContain('photo-1534528741775')
        ->and($cashier->avatar_url)->toContain('photo-1580489944761')
        ->and($kitchen->avatar_url)->toContain('photo-1577219491135');
});
