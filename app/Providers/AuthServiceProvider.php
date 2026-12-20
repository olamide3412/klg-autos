<?php

namespace App\Providers;

use App\Enums\RoleEnums;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ProvidersAuthServiceProvider;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ProvidersAuthServiceProvider
{
    protected $policies = [];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('admin', function () {
            $user = Auth::user();

            if (is_null($user)) {
                return false;
            }

            return $user->role === RoleEnums::SuperAdministrator->value ||
                $user->role === RoleEnums::Administrator->value;
        });

        Gate::define('super_admin', function () {
            $user = Auth::user();

            if (is_null($user)) {
                return false;
            }

            return $user->role === RoleEnums::SuperAdministrator->value;
        });
    }
}
