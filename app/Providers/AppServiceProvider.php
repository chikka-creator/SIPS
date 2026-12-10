<?php

namespace App\Providers;

use App\Database\Connectors\PostgresConnector;
use Illuminate\Database\PostgresConnection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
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
        // Di production (mis. Vercel di belakang proxy TLS dengan server
        // PHP internal berskema http), paksa semua URL tergenerasi https
        // agar tidak terjadi mixed content pada aset & form.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Driver pgsql memakai connector kustom agar parameter endpoint
        // Neon bisa ditambahkan ke DSN (runtime serverless/libpq lama).
        DB::extend('pgsql', function (array $config, string $name) {
            $config['options'] = is_array($config['options'] ?? null) ? $config['options'] : [];

            $connector = new PostgresConnector;
            $pdo = $connector->connect($config);

            return new PostgresConnection(
                $pdo,
                $config['database'] ?? '',
                $config['prefix'] ?? '',
                $config
            );
        });
    }
}
