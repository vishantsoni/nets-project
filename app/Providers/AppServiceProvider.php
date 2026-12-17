<?php

namespace App\Providers;

use App\Models\Examination;
use App\Models\Result;
use App\Policies\ExaminationPolicy;
use App\Policies\ResultPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::policy(Examination::class, ExaminationPolicy::class);
        Gate::policy(Result::class, ResultPolicy::class);
    }
}
