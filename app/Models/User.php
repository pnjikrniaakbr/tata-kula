<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\UserRole;
use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string $password
 * @property UserRole $role
 * @property bool $is_active
 * @property string|null $avatar_url
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, Order> $orders
 * @property-read Collection<int, ReceivableLedger> $ledgerEntries
 * @property-read Collection<int, Payment> $payments
 */
#[Fillable(['name', 'email', 'password', 'role', 'is_active', 'avatar_url'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class, 'cashier_user_id');
    }

    /**
     * Determine whether the user holds any of the given roles.
     */
    public function hasRole(UserRole ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /**
     * URL foto profil: foto unggahan bila ada, jika tidak foto bawaan sesuai peran.
     *
     * @return Attribute<string, string|null>
     */
    protected function avatarUrl(): Attribute
    {
        return Attribute::make(
            get: fn (?string $value): string => $value !== null && $value !== '' ? $value : $this->defaultAvatarUrl(),
            set: fn (?string $value): ?string => $value,
        );
    }

    /**
     * URL foto unggahan yang tersimpan di basis data, tanpa fallback bawaan peran.
     */
    public function storedAvatarUrl(): ?string
    {
        $stored = $this->getRawOriginal('avatar_url');

        return is_string($stored) && $stored !== '' ? $stored : null;
    }

    private function defaultAvatarUrl(): string
    {
        return match ($this->role) {
            UserRole::OWNER => 'https://images.unsplash.com/photo-1534528741775-53994a69daeb?auto=format&fit=crop&w=256&h=256&q=80',
            UserRole::CASHIER => 'https://images.unsplash.com/photo-1580489944761-15a19d654956?auto=format&fit=crop&w=256&h=256&q=80',
            UserRole::KITCHEN => 'https://images.unsplash.com/photo-1577219491135-ce391730fb2c?auto=format&fit=crop&w=256&h=256&q=80',
        };
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /**
     * @return HasMany<ReceivableLedger, $this>
     */
    public function ledgerEntries(): HasMany
    {
        return $this->hasMany(ReceivableLedger::class, 'recorded_by_user_id');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'recorded_by_user_id');
    }

    /**
     * @return HasMany<Procurement, $this>
     */
    public function procurements(): HasMany
    {
        return $this->hasMany(Procurement::class, 'recorded_by_user_id');
    }
}
