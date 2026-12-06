<?php

declare(strict_types=1);

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Media\CloudinaryService;
use App\Services\Media\Contracts\MediaServiceInterface;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(MediaServiceInterface::class, CloudinaryService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $this->configureGates();
    }

    /**
     * Define role-based access gates (ARCHITECTURE section 7.1).
     */
    protected function configureGates(): void
    {
        $matrix = [
            'view-financials' => [UserRole::OWNER],
            'process-sales' => [UserRole::OWNER, UserRole::CASHIER],
            'view-pos' => [UserRole::OWNER, UserRole::CASHIER, UserRole::KITCHEN],
            'manage-catering' => [UserRole::OWNER, UserRole::CASHIER],
            'view-catering' => [UserRole::OWNER, UserRole::CASHIER, UserRole::KITCHEN],
            'manage-receivables' => [UserRole::OWNER, UserRole::CASHIER],
            'configure-credit-limit' => [UserRole::OWNER],
            'manage-recipes' => [UserRole::OWNER, UserRole::KITCHEN],
            'manage-procurement' => [UserRole::OWNER, UserRole::KITCHEN],
            'manage-staff' => [UserRole::OWNER],
            'export-reports' => [UserRole::OWNER],
        ];

        foreach ($matrix as $ability => $roles) {
            Gate::define($ability, fn (User $user): bool => $user->hasRole(...$roles));
        }
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
