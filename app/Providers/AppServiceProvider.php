<?php

namespace App\Providers;

use App\Services\Directory\EvidenceCandidateProcessor;
use App\Services\Directory\SyntheticFixtureEvidenceCandidateProcessor;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(EvidenceCandidateProcessor::class, SyntheticFixtureEvidenceCandidateProcessor::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
