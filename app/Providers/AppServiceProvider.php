<?php

namespace App\Providers;

use App\Lti\ToolRegistrationRepository;
use Illuminate\Support\ServiceProvider;
use OAT\Library\Lti1p3Core\Registration\RegistrationRepositoryInterface;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(RegistrationRepositoryInterface::class, ToolRegistrationRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
