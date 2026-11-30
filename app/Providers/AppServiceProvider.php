<?php

namespace App\Providers;

use App\Models\User;
use App\Repositories\CreditRepository;
use App\Repositories\EloquentCreditRepository;
use App\Repositories\EloquentGenerationReportRepository;
use App\Repositories\EloquentGenerationRepository;
use App\Repositories\EloquentPixelforgeWebhookEventRepository;
use App\Repositories\EloquentUserRepository;
use App\Repositories\GenerationReportRepository;
use App\Repositories\GenerationRepository;
use App\Repositories\PixelforgeWebhookEventRepository;
use App\Repositories\UserRepository;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * All of the container bindings that should be registered.
     *
     * @var array<class-string, class-string>
     */
    public array $bindings = [
        CreditRepository::class => EloquentCreditRepository::class,
        GenerationReportRepository::class => EloquentGenerationReportRepository::class,
        GenerationRepository::class => EloquentGenerationRepository::class,
        PixelforgeWebhookEventRepository::class => EloquentPixelforgeWebhookEventRepository::class,
        UserRepository::class => EloquentUserRepository::class,
    ];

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
        $this->configureGates();
    }

    /**
     * Only operators (admins) can see the admin report of spend, provider costs and profit.
     */
    protected function configureGates(): void
    {
        Gate::define('viewAdminReport', fn (User $user): bool => $user->is_admin);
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
