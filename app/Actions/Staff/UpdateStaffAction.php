<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class UpdateStaffAction
{
    /**
     * Ubah profil, peran, dan status aktif staf.
     *
     * Pemilik tidak boleh menonaktifkan atau menurunkan perannya sendiri,
     * agar sistem tidak pernah kehilangan akses administrasi.
     *
     * @param  array{name: string, email: string, role: UserRole, is_active: bool, avatar_url?: string|null}  $data
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $staff, array $data): User
    {
        if ($actor->is($staff)) {
            if (! $data['is_active']) {
                throw ValidationException::withMessages([
                    'is_active' => __('Anda tidak dapat menonaktifkan akun Anda sendiri.'),
                ]);
            }

            if ($data['role'] !== $staff->role) {
                throw ValidationException::withMessages([
                    'role' => __('Anda tidak dapat mengubah peran Anda sendiri.'),
                ]);
            }
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => $data['is_active'],
        ];

        if (array_key_exists('avatar_url', $data)) {
            $payload['avatar_url'] = $data['avatar_url'];
        }

        $staff->update($payload);

        return $staff;
    }
}
