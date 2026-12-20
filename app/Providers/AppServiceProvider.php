<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Hak akses: hanya admin
        Gate::define('admin', fn (User $user) => $user->isAdmin());

        // @rupiah($angka) di Blade
        Blade::directive('rupiah', fn ($expr) => "<?php echo 'Rp' . number_format((float) ({$expr}), 0, ',', '.'); ?>");

        $this->bootstrapVercelDatabase();
    }

    private function bootstrapVercelDatabase(): void
    {
        $isVercel = isset($_ENV['VERCEL']) || isset($_SERVER['VERCEL']) || getenv('VERCEL');
        if (! $isVercel || $this->app->runningInConsole() || $this->app->environment('testing')) {
            return;
        }

        $marker = '/tmp/db_bootstrapped';
        if (file_exists($marker)) {
            return;
        }

        $lock = @fopen('/tmp/db_bootstrap.lock', 'c');
        if ($lock) {
            @flock($lock, LOCK_EX);
        }

        try {
            if (file_exists($marker)) {
                return;
            }

            if (config('database.default') === 'sqlite') {
                $dbPath = config('database.connections.sqlite.database');
                if ($dbPath && $dbPath !== ':memory:' && ! file_exists($dbPath)) {
                    @touch($dbPath);
                }
            }

            if (! Schema::hasTable('transactions')) {
                Artisan::call('migrate', ['--force' => true]);
            }

            if (User::count() === 0) {
                Artisan::call('db:seed', ['--force' => true]);
            }

            @file_put_contents($marker, '1');
        } finally {
            if ($lock) {
                @flock($lock, LOCK_UN);
                @fclose($lock);
            }
        }
    }
}
