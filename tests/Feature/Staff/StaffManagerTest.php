<?php

declare(strict_types=1);

use App\Enums\UserRole;
use App\Livewire\Staff\StaffManager;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function () {
    $this->owner = User::factory()->owner()->create();
});

describe('access', function () {
    it('lets the owner open the page', function () {
        $this->actingAs($this->owner)
            ->get(route('staff.index'))
            ->assertOk()
            ->assertSee('Manajemen Staf');
    });

    it('forbids non-owner roles', function (string $state) {
        $this->actingAs(User::factory()->{$state}()->create())
            ->get(route('staff.index'))
            ->assertForbidden();
    })->with(['cashier', 'kitchen']);

    it('redirects guests to login', function () {
        $this->get(route('staff.index'))->assertRedirect(route('login'));
    });

    it('rejects every action from a non-owner even when called directly', function (string $state) {
        $actor = User::factory()->{$state}()->create();
        $target = User::factory()->kitchen()->create();

        Livewire::actingAs($actor)->test(StaffManager::class)->assertForbidden();

        // mount() menolak, jadi pastikan data tidak berubah lewat jalur lain.
        expect($target->fresh()->is_active)->toBeTrue();
    })->with(['cashier', 'kitchen']);

    it('links the staff page from the dashboard and sidebar for the owner', function () {
        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertSee(route('staff.index'), false)
            ->assertSee('data-test="nav-staff"', false);
    });
});

describe('create', function () {
    it('creates an active, verified staff account', function () {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('name', 'Siti Kasir')
            ->set('email', 'siti@elanputra.test')
            ->set('role', UserRole::CASHIER->value)
            ->set('password', 'rahasia-123')
            ->set('password_confirmation', 'rahasia-123')
            ->call('save')
            ->assertHasNoErrors();

        $staff = User::where('email', 'siti@elanputra.test')->firstOrFail();

        expect($staff->role)->toBe(UserRole::CASHIER)
            ->and($staff->is_active)->toBeTrue()
            ->and($staff->email_verified_at)->not->toBeNull()
            ->and(Hash::check('rahasia-123', $staff->password))->toBeTrue();
    });

    it('validates the form', function (array $input, string $field) {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('name', $input['name'] ?? 'Budi')
            ->set('email', $input['email'] ?? 'budi@elanputra.test')
            ->set('role', $input['role'] ?? 'kitchen')
            ->set('password', $input['password'] ?? 'rahasia-123')
            ->set('password_confirmation', $input['confirmation'] ?? 'rahasia-123')
            ->call('save')
            ->assertHasErrors($field);
    })->with([
        'blank name' => [['name' => ''], 'name'],
        'invalid email' => [['email' => 'bukan-email'], 'email'],
        'unknown role' => [['role' => 'admin'], 'role'],
        'password mismatch' => [['confirmation' => 'beda'], 'password'],
    ]);

    it('rejects a duplicate email', function () {
        User::factory()->create(['email' => 'dupe@elanputra.test']);

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('create')
            ->set('name', 'Dupe')
            ->set('email', 'dupe@elanputra.test')
            ->set('role', 'cashier')
            ->set('password', 'rahasia-123')
            ->set('password_confirmation', 'rahasia-123')
            ->call('save')
            ->assertHasErrors('email');
    });
});

describe('update', function () {
    it('updates name, email, role, and status of another staff member', function () {
        $staff = User::factory()->cashier()->create();

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $staff->id)
            ->assertSet('name', $staff->name)
            ->set('name', 'Nama Baru')
            ->set('email', 'baru@elanputra.test')
            ->set('role', UserRole::KITCHEN->value)
            ->set('is_active', false)
            ->call('save')
            ->assertHasNoErrors();

        $staff->refresh();

        expect($staff->name)->toBe('Nama Baru')
            ->and($staff->email)->toBe('baru@elanputra.test')
            ->and($staff->role)->toBe(UserRole::KITCHEN)
            ->and($staff->is_active)->toBeFalse();
    });

    it('allows keeping the same email on edit', function () {
        $staff = User::factory()->cashier()->create();

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $staff->id)
            ->call('save')
            ->assertHasNoErrors();
    });

    it('lets the owner edit their own name and email', function () {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $this->owner->id)
            ->set('name', 'Pemilik Baru')
            ->call('save')
            ->assertHasNoErrors();

        expect($this->owner->fresh()->name)->toBe('Pemilik Baru');
    });

    it('toggles another account active state', function () {
        $staff = User::factory()->cashier()->create();

        $component = Livewire::actingAs($this->owner)->test(StaffManager::class);

        $component->call('toggleActive', $staff->id);
        expect($staff->fresh()->is_active)->toBeFalse();

        $component->call('toggleActive', $staff->id);
        expect($staff->fresh()->is_active)->toBeTrue();
    });
});

describe('self protection', function () {
    it('refuses to deactivate the owner themself via the form', function () {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $this->owner->id)
            ->set('is_active', false)
            ->call('save')
            ->assertHasErrors('is_active');

        expect($this->owner->fresh()->is_active)->toBeTrue();
    });

    it('refuses to demote the owner themself', function (UserRole $role) {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $this->owner->id)
            ->set('role', $role->value)
            ->call('save')
            ->assertHasErrors('role');

        expect($this->owner->fresh()->role)->toBe(UserRole::OWNER);
    })->with([UserRole::CASHIER, UserRole::KITCHEN]);

    it('refuses to deactivate the owner themself via the toggle action', function () {
        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('toggleActive', $this->owner->id);

        expect($this->owner->fresh()->is_active)->toBeTrue();
    });

    it('does not let the owner reset their own password through this screen', function () {
        $before = $this->owner->password;

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('startReset', $this->owner->id)
            ->set('password', 'rahasia-123')
            ->set('password_confirmation', 'rahasia-123')
            ->call('resetPassword')
            ->assertHasErrors('password');

        expect($this->owner->fresh()->password)->toBe($before);
    });

    it('still allows demoting a different owner account', function () {
        $otherOwner = User::factory()->owner()->create();

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('edit', $otherOwner->id)
            ->set('role', UserRole::CASHIER->value)
            ->call('save')
            ->assertHasNoErrors();

        expect($otherOwner->fresh()->role)->toBe(UserRole::CASHIER);
    });
});

describe('reset password', function () {
    it('resets the password and ends the staff member sessions', function () {
        // phpunit.xml memakai driver array; produksi memakai database.
        config(['session.driver' => 'database']);

        $staff = User::factory()->cashier()->create();
        $otherStaff = User::factory()->kitchen()->create();

        foreach ([$staff, $otherStaff] as $user) {
            DB::table('sessions')->insert([
                'id' => 'session-'.$user->id,
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Pest',
                'payload' => '',
                'last_activity' => time(),
            ]);
        }

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('startReset', $staff->id)
            ->set('password', 'sandi-baru-123')
            ->set('password_confirmation', 'sandi-baru-123')
            ->call('resetPassword')
            ->assertHasNoErrors();

        expect(Hash::check('sandi-baru-123', $staff->fresh()->password))->toBeTrue()
            ->and(DB::table('sessions')->where('user_id', $staff->id)->exists())->toBeFalse()
            ->and(DB::table('sessions')->where('user_id', $otherStaff->id)->exists())->toBeTrue();
    });

    it('requires a confirmed password', function () {
        $staff = User::factory()->cashier()->create();
        $before = $staff->password;

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->call('startReset', $staff->id)
            ->set('password', 'sandi-baru-123')
            ->set('password_confirmation', 'beda')
            ->call('resetPassword')
            ->assertHasErrors('password');

        expect($staff->fresh()->password)->toBe($before);
    });
});

describe('listing', function () {
    it('lists every staff member with role and status', function () {
        $active = User::factory()->cashier()->create(['name' => 'Aktif Kasir']);
        $inactive = User::factory()->kitchen()->inactive()->create(['name' => 'Nonaktif Dapur']);

        Livewire::actingAs($this->owner)
            ->test(StaffManager::class)
            ->assertSee($active->name)
            ->assertSee($inactive->name)
            ->assertSee('Kasir')
            ->assertSee('Dapur')
            ->assertSee('Nonaktif');
    });
});
