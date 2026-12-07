<?php

namespace Sario\CrudDataTable\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

class MakeCrudDataTableCommand extends Command
{
    protected $signature = 'make:crud-datatable
                            {name : The DataTable class name (e.g. UsersDataTable or Admin/UsersDataTable)}
                            {--model= : Optional Eloquent model name (e.g. User)}
                            {--crud : Include AJAX Modal CRUD header & row action buttons}
                            {--force : Overwrite existing DataTable file}';

    protected $description = 'Create a new Sario CrudDataTable class';

    public function handle(Filesystem $files): int
    {
        $rawName = str_replace('\\', '/', trim((string) $this->argument('name')));
        if (! str_ends_with($rawName, 'DataTable')) {
            $rawName .= 'DataTable';
        }

        $segments = explode('/', $rawName);
        $className = Str::studly((string) array_pop($segments));
        $subNamespace = $segments !== []
            ? '\\'.implode('\\', array_map(fn (string $s): string => Str::studly($s), $segments))
            : '';

        $namespace = 'App\\DataTables'.$subNamespace;
        $relativePath = 'DataTables/'.($segments !== [] ? implode('/', array_map(fn (string $s): string => Str::studly($s), $segments)).'/' : '').$className.'.php';
        $targetPath = app_path($relativePath);

        if ($files->exists($targetPath) && ! $this->option('force')) {
            $this->error("DataTable already exists at [{$targetPath}]. Use --force to overwrite.");

            return self::FAILURE;
        }

        $modelInput = trim((string) ($this->option('model') ?: ''));
        if ($modelInput === '') {
            $guessed = preg_replace('/DataTable$/i', '', $className) ?: 'User';
            $modelClass = Str::studly(Str::singular($guessed));
        } else {
            $modelClass = Str::studly(class_basename($modelInput));
        }

        $modelFqcn = str_contains($modelInput, '\\') ? ltrim($modelInput, '\\') : "App\\Models\\{$modelClass}";
        $routePrefix = Str::plural(Str::kebab($modelClass));
        $withCrud = (bool) $this->option('crud');

        $files->ensureDirectoryExists(dirname($targetPath));
        $files->put($targetPath, $this->buildStub($namespace, $className, $modelFqcn, $modelClass, $routePrefix, $withCrud));

        $this->info("CrudDataTable [{$targetPath}] created successfully.");

        return self::SUCCESS;
    }

    protected function buildStub(
        string $namespace,
        string $className,
        string $modelFqcn,
        string $modelClass,
        string $routePrefix,
        bool $withCrud,
    ): string {
        $actionImport = $withCrud ? "use Sario\\CrudDataTable\\Support\\Action;\n" : '';
        $headerActionsMethod = $withCrud ? <<<PHP

    public function headerActions(): array
    {
        return [
            Action::create(route('{$routePrefix}.create'), 'New {$modelClass}')
                ->heading('Create {$modelClass}'),
        ];
    }
PHP : '';

        $actionsColumn = $withCrud ? "\n            Column::actions()," : '';
        $configureBody = $withCrud ? <<<PHP
        return \$table
            ->editColumn('created_at', fn ({$modelClass} \$row): string => \$row->created_at?->format('M d, Y H:i') ?? '—')
            ->addColumn('actions', fn ({$modelClass} \$row): string => self::rowActions([
                Action::edit(route('{$routePrefix}.edit', \$row), record: \$row->getKey())
                    ->heading('Edit {$modelClass}'),
                Action::delete(route('{$routePrefix}.destroy', \$row)),
            ]))
            ->rawColumns(['actions']);
PHP : <<<PHP
        return \$table
            ->editColumn('created_at', fn ({$modelClass} \$row): string => \$row->created_at?->format('M d, Y H:i') ?? '—');
PHP;

        return <<<PHP
<?php

namespace {$namespace};

use {$modelFqcn};
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Sario\CrudDataTable\CrudDataTable;
{$actionImport}use Sario\CrudDataTable\Support\Column;
use Sario\CrudDataTable\Support\Filter;
use Yajra\DataTables\EloquentDataTable;

class {$className} extends CrudDataTable
{{$headerActionsMethod}

    public function filters(): array
    {
        return [
            // Filter::select('status', 'All Statuses', ['active' => 'Active', 'inactive' => 'Inactive']),
        ];
    }

    public function columns(): array
    {
        return [
            Column::index(),
            Column::make('id', 'ID')->mono()->width('80px'),
            Column::make('created_at', 'Created'),{$actionsColumn}
        ];
    }

    public function query(Request \$request): Builder
    {
        return {$modelClass}::query();
    }

    protected function configure(EloquentDataTable \$table): EloquentDataTable
    {
{$configureBody}
    }
}

PHP;
    }
}
