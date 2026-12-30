<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\ClientDetailType;
use App\Models\Role;
use App\Models\Tag;
use App\Models\Task;
use App\Models\User;
use App\Policies\ClientDetailTypePolicy;
use App\Policies\ClientPolicy;
use App\Policies\RolePolicy;
use App\Policies\TagPolicy;
use App\Policies\TaskPolicy;
use App\Policies\UserPolicy;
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
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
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

    /**
     * Configure model policies.
     */
    protected function configurePolicies(): void
    {
        Gate::policy(Client::class, ClientPolicy::class);
        Gate::policy(ClientDetailType::class, ClientDetailTypePolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Tag::class, TagPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(Task::class, TaskPolicy::class);
    }
}
