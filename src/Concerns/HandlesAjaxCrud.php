<?php

namespace Sario\CrudDataTable\Concerns;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sario\CrudDataTable\Facades\CrudResponse;

trait HandlesAjaxCrud
{
    /**
     * @param  array<string, mixed>  $data
     */
    protected function createModal(
        string $heading,
        string|View $view,
        array $data = [],
        ?string $submitUrl = null,
        string $submitLabel = 'Create',
        string $width = 'md',
        ?string $table = null,
    ): JsonResponse {
        return CrudResponse::createModal(
            heading: $heading,
            view: $view,
            data: $data,
            submitUrl: $submitUrl,
            submitLabel: $submitLabel,
            width: $width,
            table: $table,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function editModal(
        string $heading,
        string|View $view,
        array $data = [],
        ?string $submitUrl = null,
        int|string|null $record = null,
        string $method = 'PUT',
        string $submitLabel = 'Save Changes',
        string $width = 'md',
        ?string $table = null,
    ): JsonResponse {
        return CrudResponse::editModal(
            heading: $heading,
            view: $view,
            data: $data,
            submitUrl: $submitUrl,
            record: $record,
            method: $method,
            submitLabel: $submitLabel,
            width: $width,
            table: $table,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function viewModal(
        string $heading,
        string|View $view,
        array $data = [],
        string $width = 'md',
    ): JsonResponse {
        return CrudResponse::viewModal(
            heading: $heading,
            view: $view,
            data: $data,
            width: $width,
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function createdResponse(
        string $message = 'Record created successfully.',
        int|string|null $record = null,
        ?string $table = null,
        string $navigatePage = 'first',
        array $meta = [],
    ): JsonResponse {
        return CrudResponse::created($message, $record, $table, $navigatePage, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function updatedResponse(
        string $message = 'Changes saved successfully.',
        int|string|null $record = null,
        ?string $table = null,
        array $meta = [],
    ): JsonResponse {
        return CrudResponse::updated($message, $record, $table, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function deletedResponse(
        string $message = 'Record deleted successfully.',
        int|string|null $record = null,
        ?string $table = null,
        array $meta = [],
    ): JsonResponse {
        return CrudResponse::deleted($message, $record, $table, $meta);
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    protected function succeededResponse(
        string $message = 'Action completed successfully.',
        int|string|null $record = null,
        ?string $table = null,
        bool $reloadPage = false,
        array $meta = [],
    ): JsonResponse {
        return CrudResponse::succeeded($message, $record, $table, $reloadPage, $meta);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    protected function failedResponse(
        string $message,
        int $status = 400,
        string $heading = 'Error',
        array $errors = [],
    ): JsonResponse {
        return CrudResponse::failed($message, $status, $heading, $errors);
    }

    protected function wantsForceDelete(Request $request): bool
    {
        return $request->boolean('force_delete');
    }
}
