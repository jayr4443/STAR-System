<?php
namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        Paginator::useTailwind();

        // Do not open a database connection during app boot.
        // Laravel will connect lazily only when a request actually needs data,
        // which makes startup faster and avoids full app failure if DB is temporarily unavailable.
    }
}
