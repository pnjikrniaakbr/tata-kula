<?php

declare(strict_types=1);

namespace App\Livewire\Staff;

use App\Actions\Staff\CreateStaffAction;
use App\Actions\Staff\ResetStaffPasswordAction;
use App\Actions\Staff\UpdateStaffAction;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Enums\UserRole;
use App\Models\User;
use App\Services\Media\Contracts\MediaServiceInterface;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

#[Title('Manajemen Staf')]
class StaffManager extends Component
{
    use PasswordValidationRules, ProfileValidationRules, WithFileUploads;

    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'cashier';

    public bool $is_active = true;

    public string $password = '';

    public string $password_confirmation = '';

    public ?int $resettingId = null;

    public ?TemporaryUploadedFile $photo = null;

    public ?string $existingAvatarUrl = null;

    public function mount(): void
    {
        $this->authorize('manage-staff');
    }

    /**
     * @return Collection<int, User>
     */
    #[Computed]
    public function staff(): Collection
    {
        return User::query()->orderBy('name')->get();
    }

    /**
     * Hanya pemilik yang boleh mengunggah atau mengganti foto staf.
     */
    #[Computed]
    public function canManagePhotos(): bool
    {
        return $this->actor()->role === UserRole::OWNER;
    }

    /**
     * @return list<UserRole>
     */
    #[Computed]
    public function roles(): array
    {
        return UserRole::cases();
    }

    public function create(): void
    {
        $this->authorize('manage-staff');

        $this->resetForm();
        Flux::modal('staff-form')->show();
    }

    public function edit(int $id): void
    {
        $this->authorize('manage-staff');

        $staff = User::query()->findOrFail($id);

        $this->resetForm();
        $this->editingId = $staff->id;
        $this->name = $staff->name;
        $this->email = $staff->email;
        $this->role = $staff->role->value;
        $this->is_active = $staff->is_active;
        $this->existingAvatarUrl = $staff->storedAvatarUrl();

        Flux::modal('staff-form')->show();
    }

    public function save(CreateStaffAction $create, UpdateStaffAction $update, MediaServiceInterface $media): void
    {
        $this->authorize('manage-staff');

        $actor = $this->actor();

        if ($this->photo !== null) {
            abort_unless($actor->role === UserRole::OWNER, 403);
        }

        if ($this->editingId === null) {
            $validated = $this->validate([
                ...$this->profileRules(),
                'role' => ['required', Rule::enum(UserRole::class)],
                'password' => $this->passwordRules(),
                'photo' => $this->photoRules(),
            ]);

            $create->execute([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'role' => UserRole::from($validated['role']),
                'avatar_url' => $this->uploadPhoto($media),
            ]);

            Flux::toast(variant: 'success', text: __('Akun staf dibuat.'));
        } else {
            $staff = User::query()->findOrFail($this->editingId);

            $validated = $this->validate([
                ...$this->profileRules($staff->id),
                'role' => ['required', Rule::enum(UserRole::class)],
                'is_active' => ['boolean'],
                'photo' => $this->photoRules(),
            ]);

            $oldAvatarUrl = $staff->storedAvatarUrl();
            $newAvatarUrl = $this->uploadPhoto($media);

            $payload = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => UserRole::from($validated['role']),
                'is_active' => (bool) $validated['is_active'],
            ];

            if ($newAvatarUrl !== null) {
                $payload['avatar_url'] = $newAvatarUrl;
            }

            $update->execute($actor, $staff, $payload);

            if ($newAvatarUrl !== null) {
                $media->deleteByUrl($oldAvatarUrl);
            }

            Flux::toast(variant: 'success', text: __('Akun staf diperbarui.'));
        }

        unset($this->staff);
        $this->dispatch('tatakula-saved', message: __('Berhasil Disimpan!'));
        $this->resetForm();
        Flux::modal('staff-form')->close();
    }

    public function toggleActive(int $id, UpdateStaffAction $update): void
    {
        $this->authorize('manage-staff');

        $staff = User::query()->findOrFail($id);

        try {
            $update->execute($this->actor(), $staff, [
                'name' => $staff->name,
                'email' => $staff->email,
                'role' => $staff->role,
                'is_active' => ! $staff->is_active,
            ]);
        } catch (ValidationException $e) {
            Flux::toast(variant: 'danger', text: (string) collect($e->errors())->flatten()->first());

            return;
        }

        unset($this->staff);
        Flux::toast(
            variant: 'success',
            text: $staff->is_active ? __('Akun diaktifkan.') : __('Akun dinonaktifkan.'),
        );
    }

    public function startReset(int $id): void
    {
        $this->authorize('manage-staff');

        $staff = User::query()->findOrFail($id);

        $this->resetForm();
        $this->resettingId = $staff->id;

        Flux::modal('staff-reset')->show();
    }

    public function resetPassword(ResetStaffPasswordAction $reset): void
    {
        $this->authorize('manage-staff');

        $validated = $this->validate(['password' => $this->passwordRules()]);

        $staff = User::query()->findOrFail($this->resettingId);

        $reset->execute($this->actor(), $staff, $validated['password']);

        $this->resetForm();
        Flux::modal('staff-reset')->close();
        Flux::toast(variant: 'success', text: __('Kata sandi staf disetel ulang.'));
    }

    /**
     * @return list<mixed>
     */
    private function photoRules(): array
    {
        return ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'];
    }

    /**
     * Unggah foto staf ke Cloudinary. Hanya pemilik yang boleh.
     */
    private function uploadPhoto(MediaServiceInterface $media): ?string
    {
        if ($this->photo === null) {
            return null;
        }

        abort_unless($this->actor()->role === UserRole::OWNER, 403);

        return $media->uploadImage($this->photo, (string) config('tatakula.cloudinary_folders.avatars', 'tata-kula/avatars'));
    }

    private function actor(): User
    {
        $user = Auth::user();
        assert($user instanceof User);

        return $user;
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'resettingId', 'name', 'email', 'role', 'is_active', 'password', 'password_confirmation', 'photo', 'existingAvatarUrl']);
        $this->resetValidation();
    }
}
