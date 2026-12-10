<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\User;
use App\Support\CompanyContext;
use Illuminate\Support\Facades\Gate;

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
        Gate::define('enter-admin', function (User $user) {
            return $user->role === 'Admin' && $user->company_id === 1;
        });

        // Host-company (FCU) staff are eligible to be assigned as consultants.
        // This only gates access to the consultant area itself — actual access to a
        // given client still requires a live ClientUser assignment for that company.
        Gate::define('consultant-access', function (User $user) {
            return $user->company_id === 1;
        });

        // Risk Management (incl. SOAR) is for FCU's own use until it's released to clients.
        // risk-access: the person is FCU staff. Checked for someone other than the logged-in
        // user (who to email), including from the scheduler, so it never looks at the session.
        Gate::define('risk-access', function (User $user) {
            return $user->company_id === 1;
        });

        // risk-module: the module is open in the space being worked in, i.e. FCU staff in
        // FCU's own space. A consultant who has entered a client's space doesn't get it there.
        Gate::define('risk-module', function (User $user) {
            return $user->company_id === 1 && CompanyContext::id() === 1;
        });
    }
}
