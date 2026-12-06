<?php

declare(strict_types=1);

namespace App\Actions\Staff;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResetStaffPasswordAction
{
    /**
     * Setel ulang kata sandi staf dan putuskan seluruh sesi aktifnya.
     *
     * Kata sandi pemilik sendiri diubah lewat pengaturan keamanan, bukan di sini.
     *
     * @throws ValidationException
     */
    public function execute(User $actor, User $staff, string $password): void
    {
        if ($actor->is($staff)) {
            throw ValidationException::withMessages([
                'password' => __('Ubah kata sandi Anda sendiri lewat pengaturan keamanan.'),
            ]);
        }

        DB::transaction(function () use ($staff, $password): void {
            $staff->forceFill([
                'password' => $password,
                'remember_token' => Str::random(60),
            ])->save();

            if (config('session.driver') === 'database') {
                DB::table(config('session.table', 'sessions'))
                    ->where('user_id', $staff->getKey())
                    ->delete();
            }
        });
    }
}
