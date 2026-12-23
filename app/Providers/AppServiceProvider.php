<?php

namespace App\Providers;

use App\Ai\CodexGateway;
use App\Models\User;
use App\Strategies\AI\CodexImageGenerator;
use App\Strategies\AI\ImageGenerator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\DevCommands;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Ai\AiManager;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ImageGenerator::class, CodexImageGenerator::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
        $ai = $this->app->make(AiManager::class);
        $ai->extend('codex', fn ($app, $config) => $ai->createOpenaiDriver($config)->useTextGateway($app->make(CodexGateway::class)));

        if ($this->app->environment('local') && config('product-images.enabled')) {
            DevCommands::artisan('queue:work --queue=product-images --tries=1 --timeout=650', 'product-images');
            DevCommands::artisan('schedule:work', 'scheduler');
        }
        Gate::define('use-codex', fn (User $user): bool => app()->environment(['local', 'testing']) && config('product-images.enabled')
            && $user->is_admin && $user->hasVerifiedEmail() && $user->id === config('product-images.owner')
        );
        Gate::define('generate-product-image', fn (User $user): bool => $user->can('use-codex'));
        Gate::define('access-admin', fn (User $user): bool => $user->is_admin === true);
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
