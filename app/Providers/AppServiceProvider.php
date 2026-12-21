<?php

namespace App\Providers;

use App\Enums\Feature;
use App\Enums\RequirementStage;
use App\Enums\Role;
use App\Models\User;
use App\Services\Eligibility\EligibilityChecker;
use App\Services\Sevima\FakeSevimaClient;
use App\Services\Sevima\SevimaClient;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use InvalidArgumentException;
use Spatie\Permission\PermissionRegistrar;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SevimaClient::class, fn (): SevimaClient => match (config('services.sevima.driver')) {
            'demo' => new FakeSevimaClient,
            default => throw new InvalidArgumentException(
                'No SEVIMA client is available for driver ['.config('services.sevima.driver').']. Only "demo" exists until the campus provides the official API contract.',
            ),
        });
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
     * Gates for actions that depend on more than a role permission.
     */
    protected function configureGates(): void
    {
        /*
         * Administrators pass every feature permission, including ones added
         * later, without re-syncing the role. Policies (program scope, chat
         * participants), students'/lecturers' own menus, and the program's
         * academic operations (Kaprodi/Sekprodi work) are not bypassed.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->hasRole(Role::Admin->value)) {
                return null;
            }

            $permission = $this->app->make(PermissionRegistrar::class)
                ->getPermissions(['name' => $ability, 'guard_name' => 'web'])
                ->first();

            if ($permission === null) {
                return null;
            }

            $feature = Feature::tryFrom((string) $permission->getAttribute('feature'));

            return $feature?->isPersonal() === true || $feature?->isProgramOperation() === true ? null : true;
        });

        /*
         * A student may submit a title only when the server-side eligibility
         * check passes at the moment of the request (PLANNING.md 4.3).
         */
        Gate::define('submit-title', fn (User $user): bool => $user->can(Feature::TitleSubmissions->permission(Feature::Create))
            && $this->app->make(EligibilityChecker::class)
                ->checkUser($user, RequirementStage::TitleSubmission)
                ->isEligible());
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
