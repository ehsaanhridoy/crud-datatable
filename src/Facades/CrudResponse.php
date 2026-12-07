<?php

namespace Sario\CrudDataTable\Facades;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Facade;
use Sario\CrudDataTable\Http\CrudResponseManager;

/**
 * @method static JsonResponse modal(string $heading, string|View $view, array<string, mixed> $data = [], ?string $submitUrl = null, string $method = 'POST', ?string $submitLabel = null, string $width = 'md', string $intent = 'view', int|string|null $record = null, ?string $table = null)
 * @method static JsonResponse createModal(string $heading, string|View $view, array<string, mixed> $data = [], ?string $submitUrl = null, string $submitLabel = 'Create', string $width = 'md', ?string $table = null)
 * @method static JsonResponse editModal(string $heading, string|View $view, array<string, mixed> $data = [], ?string $submitUrl = null, int|string|null $record = null, string $method = 'PUT', string $submitLabel = 'Save Changes', string $width = 'md', ?string $table = null)
 * @method static JsonResponse viewModal(string $heading, string|View $view, array<string, mixed> $data = [], string $width = 'md')
 * @method static JsonResponse created(string $message = 'Record created successfully.', int|string|null $record = null, ?string $table = null, string $navigatePage = 'first', array<string, mixed> $meta = [])
 * @method static JsonResponse updated(string $message = 'Changes saved successfully.', int|string|null $record = null, ?string $table = null, array<string, mixed> $meta = [])
 * @method static JsonResponse deleted(string $message = 'Record deleted successfully.', int|string|null $record = null, ?string $table = null, array<string, mixed> $meta = [])
 * @method static JsonResponse succeeded(string $message = 'Action completed successfully.', int|string|null $record = null, ?string $table = null, bool $reloadPage = false, array<string, mixed> $meta = [])
 * @method static JsonResponse failed(string $message, int $status = 400, string $heading = 'Error', array<string, list<string>> $errors = [])
 *
 * @see CrudResponseManager
 */
class CrudResponse extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return CrudResponseManager::class;
    }
}
