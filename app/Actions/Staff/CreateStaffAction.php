<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Enums\UserRole;
use App\Models\User;

class CreateStaffAction
{
    /**
     * Buat akun staf baru. Akun dibuat aktif dan emailnya dianggap terverifikasi
     * karena pembuatnya adalah pemilik, bukan pendaftaran publik.
     *
     * @param  array{name: string, email: string, password: string, role: UserRole, avatar_url?: string|null}  $data
     */
    public function execute(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'role' => $data['role'],
            'is_active' => true,
            'avatar_url' => $data['avatar_url'] ?? null,
        ]);
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }
}
