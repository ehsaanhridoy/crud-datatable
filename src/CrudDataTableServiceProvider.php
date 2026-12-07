<?php

namespace Sario\CrudDataTable;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Sario\CrudDataTable\Console\Commands\MakeCrudDataTableCommand;
use Sario\CrudDataTable\Http\Controllers\AssetController;
use Sario\CrudDataTable\Http\CrudResponseManager;

class CrudDataTableServiceProvider extends ServiceProvider
{
    public const VERSION = '1.0.0';

    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/crud-datatable.php', 'crud-datatable');

        $this->app->singleton(CrudResponseManager::class, fn (): CrudResponseManager => new CrudResponseManager);
        $this->app->alias(CrudResponseManager::class, 'crud-response');
    }

    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../resources/views', 'crud-datatable');

        $this->registerAssetRoutes();
        $this->registerBladeComponentsAndDirectives();

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/crud-datatable.php' => config_path('crud-datatable.php'),
            ], 'crud-datatable-config');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/crud-datatable'),
            ], 'crud-datatable-views');

            $this->publishes([
                __DIR__.'/../resources/assets/css/crud-datatable.css' => public_path('vendor/crud-datatable/crud-datatable.css'),
                __DIR__.'/../resources/assets/js/crud-datatable.js' => public_path('vendor/crud-datatable/crud-datatable.js'),
            ], 'crud-datatable-assets');

            $this->commands([
                MakeCrudDataTableCommand::class,
            ]);
        }
    }

    protected function registerAssetRoutes(): void
    {
        $prefix = trim((string) config('crud-datatable.route_prefix', '_crud-datatable'), '/');

        Route::prefix($prefix)
            ->name('crud-datatable.assets.')
            ->group(function (): void {
                Route::get('/crud-datatable.css', [AssetController::class, 'css'])->name('css');
                Route::get('/crud-datatable.js', [AssetController::class, 'js'])->name('js');
            });
    }

    protected function registerBladeComponentsAndDirectives(): void
    {
        Blade::component('crud-datatable::components.datatable', 'crud-datatable');
        Blade::component('crud-datatable::components.modal-form', 'crud-datatable-form');

        Blade::directive('crudDatatableStyles', function (): string {
            return "<?php echo view('crud-datatable::partials.styles')->render(); ?>";
        });

        Blade::directive('crudDatatableScripts', function (): string {
            return "<?php echo view('crud-datatable::partials.scripts')->render(); ?>";
        });
    }

    public static function cssUrl(): string
    {
        if (is_file(public_path('vendor/crud-datatable/crud-datatable.css'))) {
            return asset('vendor/crud-datatable/crud-datatable.css').'?v='.self::VERSION;
        }

        return route('crud-datatable.assets.css', ['v' => self::VERSION], false);
    }

    public static function jsUrl(): string
    {
        if (is_file(public_path('vendor/crud-datatable/crud-datatable.js'))) {
            return asset('vendor/crud-datatable/crud-datatable.js').'?v='.self::VERSION;
        }

        return route('crud-datatable.assets.js', ['v' => self::VERSION], false);
    }
}
