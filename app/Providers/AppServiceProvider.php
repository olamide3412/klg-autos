<?php

namespace App\Providers;

use App\Enums\GenderEnums;
use App\Enums\OccupationEnums;
use App\Enums\RoleEnums;
use App\Enums\StatusEnums;
use App\Helpers\EnumHelper;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;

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
        Schema::defaultStringLength(191);

        Model::preventLazyLoading();
        //
        Model::unguard();

        Paginator::useTailwind();
        date_default_timezone_set(config('app.timezone', 'UTC'));
        Carbon::setLocale(config('app.locale', 'en'));


        Inertia::share([
            'enums' => fn () => EnumHelper::options([
                'roles' => RoleEnums::class,
                'genders' => GenderEnums::class,
                'occupations' => OccupationEnums::class,
                'statuses'  => StatusEnums::class,
                // Add more enums here as needed
            ])
        ]);

    }
}
