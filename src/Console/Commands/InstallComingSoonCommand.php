<?php

namespace Modules\ComingSoon\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Route;

/**
 * Writes the application's `config/coming-soon.php` with its sign-in pages kept open, so
 * an administrator who signs out can sign in again. The names are Laravel's own (guests
 * are sent to `login`, reset mails link to `password.reset`), kept only when the
 * application has them. The file is the application's: an existing one is left alone.
 */
class InstallComingSoonCommand extends Command
{
    private const SIGN_IN_ROUTES = ['login', 'password.request', 'password.reset'];

    protected $signature = 'coming-soon:install';

    protected $description = 'Keep the application\'s sign-in pages open while Coming Soon is on';

    public function handle(Filesystem $files): int
    {
        $path = config_path('coming-soon.php');

        if ($files->exists($path)) {
            $this->components->info('config/coming-soon.php already exists: left as it is.');

            return self::SUCCESS;
        }

        $routes = array_values(array_filter(self::SIGN_IN_ROUTES, Route::has(...)));

        if ($routes === []) {
            $this->components->warn('No sign-in page found. Before you turn Coming Soon on, add your sign-in routes to except_routes in config/coming-soon.php, or install a sign-in module and run: php artisan coming-soon:install');

            return self::SUCCESS;
        }

        $list = implode('', array_map(fn (string $route): string => "        '{$route}',\n", $routes));

        $files->put($path, str_replace(
            "'except_routes' => [],",
            "'except_routes' => [\n{$list}    ],",
            $files->get(module_path('coming-soon', 'config/config.php')),
        ));

        $this->components->info('config/coming-soon.php keeps these pages open: '.implode(', ', $routes).'.');

        if ($this->laravel->configurationIsCached()) {
            $this->components->warn('Your config is cached, so this applies only after: php artisan config:cache');
        }

        return self::SUCCESS;
    }
}
