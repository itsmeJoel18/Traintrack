<?php

namespace App\Providers;

use App\Models\ApplicantApplication;
use App\Models\TraineeDocument;
use App\Policies\ApplicantApplicationPolicy;
use App\Policies\TraineeDocumentPolicy;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::policy(TraineeDocument::class, TraineeDocumentPolicy::class);
        Gate::policy(ApplicantApplication::class, ApplicantApplicationPolicy::class);
    }
}
