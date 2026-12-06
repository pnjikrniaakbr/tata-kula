<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the initial staff accounts.
     */
    public function run(): void
    {
        $accounts = [
            ['name' => 'Pemilik Elan Putra', 'email' => 'owner@elanputra.com', 'role' => UserRole::OWNER],
            ['name' => 'Kasir Elan Putra', 'email' => 'kasir@elanputra.com', 'role' => UserRole::CASHIER],
            ['name' => 'Dapur Elan Putra', 'email' => 'kitchen@elanputra.com', 'role' => UserRole::KITCHEN],
        ];

        foreach ($accounts as $account) {
            User::query()->updateOrCreate(
                ['email' => $account['email']],
                [
                    'name' => $account['name'],
                    'password' => 'password',
                    'role' => $account['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ],
            );
        }
    }
}
