<?php

namespace App\Modules\Shared;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

abstract class ModuleServiceProvider extends ServiceProvider
{
    /** Dossier racine du module : la classe fille retourne __DIR__. */
    abstract protected function modulePath(): string;

    public function boot(): void
    {
        $migrations = $this->modulePath().'/Infrastructure/Database/Migrations';
        if (is_dir($migrations)) {
            $this->loadMigrationsFrom($migrations);
        }

        $routes = $this->modulePath().'/Http/routes.php';
        if (is_file($routes)) {
            Route::middleware('api')->prefix('api/v1')->group($routes);
        }
    }
}
