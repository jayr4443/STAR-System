<?php
namespace App\Providers;

use App\Models\User;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        $this->registerPolicies();

        // DPC gets access to every ability EXCEPT user management.
        // Evaluated before the specific Gate::define() calls below.
        Gate::before(function (User $u, string $ability) {
            if ($u->isDpc() && $ability !== 'manage-users') {
                return true;
            }
            return null; // fall through to the specific gate definition
        });

        Gate::define('create-bookings',    fn(User $u) => $u->isSalesAdmin());
        Gate::define('view-bookings',      fn(User $u) => true);
        Gate::define('create-picklists',   fn(User $u) => $u->isDpc());
        Gate::define('view-picklists',     fn(User $u) => true);
        Gate::define('generate-documents', fn(User $u) => $u->isDpc() || $u->isAdmin());
        Gate::define('manage-grs',          fn(User $u) => $u->isWarehouse() || $u->isDpc() || $u->isAdmin());
        Gate::define('manage-zret',         fn(User $u) => $u->isDpc() || $u->isAdmin());
        Gate::define('manage-replacements', fn(User $u) => $u->isSalesAdmin() || $u->isDpc() || $u->isAdmin());
        Gate::define('manage-maintenance', fn(User $u) => $u->isAdmin());
        Gate::define('manage-users',       fn(User $u) => $u->isAdmin());

        // CMCU (Credit Management & Collections Unit) — aging module only.
        Gate::define('view-aging', fn(User $u) => $u->isCmcu() || $u->isAdmin());
    }
}
