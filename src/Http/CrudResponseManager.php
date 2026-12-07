<?php

namespace Sario\CrudDataTable\Http;

use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;

class CrudResponseManager
{
    /**
     * Return a single-roundtrip AJAX modal payload ready to render on the client.
     *
     * @param  array<string, mixed>  $data
     */
    public function modal(
        string $heading,
        string|View $view,
        array $data = [],
        ?string $submitUrl = null,
        string $method = 'POST',
        ?string $submitLabel = null,
        string $width = 'md',
        string $intent = 'view',
        int|string|null $record = null,
        ?string $table = null,
    ): JsonResponse {
        $html = $view instanceof View
            ? $view->with($data)->render()
            : (view()->exists($view) ? view($view, $data)->render() : $view);

        $resolvedLabel = $submitLabel ?? match ($intent) {
            'create' => 'Create',
            'edit' => 'Save Changes',
            default => null,
        };

        return response()->json([
            'status' => 'success',
            'modal' => [
                'heading' => $heading,
                'html' => $html,
                'submitUrl' => $submitUrl,
                'method' => strtoupper($method),
                'submitLabel' => $resolvedLabel,
                'width' => $width,
                'intent' => $intent,
                'record' => $record,
                'table' => $table,
            ],
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function createModal(
        string $heading,
        string|View $view,
        array $data = [],
        ?string $submitUrl = null,
        string $submitLabel = 'Create',
        string $width = 'md',
        ?string $table = null,
    ): JsonResponse {
        return $this->modal(
            heading: $heading,
            view: $view,
            data: $data,
            submitUrl: $submitUrl,
            method: 'POST',
            submitLabel: $submitLabel,
            width: $width,
            intent: 'create',
            table: $table,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function editModal(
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
        return $this->modal(
            heading: $heading,
            view: $view,
            data: $data,
            submitUrl: $submitUrl,
            method: $method,
            submitLabel: $submitLabel,
            width: $width,
            intent: 'edit',
            record: $record,
            table: $table,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function viewModal(
        string $heading,
        string|View $view,
        array $data = [],
        string $width = 'md',
    ): JsonResponse {
        return $this->modal(
            heading: $heading,
            view: $view,
            data: $data,
            width: $width,
            intent: 'view',
        );
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function created(
        string $message = 'Record created successfully.',
        int|string|null $record = null,
        ?string $table = null,
        string $navigatePage = 'first',
        array $meta = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'status' => 'success',
            'heading' => 'Created',
            'intent' => 'create',
            'message' => $message,
            'record' => $record,
            'table' => $table,
            'navigatePage' => $navigatePage,
        ], $meta));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function updated(
        string $message = 'Changes saved successfully.',
        int|string|null $record = null,
        ?string $table = null,
        array $meta = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'status' => 'success',
            'heading' => 'Updated',
            'intent' => 'edit',
            'message' => $message,
            'record' => $record,
            'table' => $table,
        ], $meta));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function deleted(
        string $message = 'Record deleted successfully.',
        int|string|null $record = null,
        ?string $table = null,
        array $meta = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'status' => 'success',
            'heading' => 'Deleted',
            'intent' => 'delete',
            'message' => $message,
            'record' => $record,
            'table' => $table,
        ], $meta));
    }

    /**
     * @param  array<string, mixed>  $meta
     */
    public function succeeded(
        string $message = 'Action completed successfully.',
        int|string|null $record = null,
        ?string $table = null,
        bool $reloadPage = false,
        array $meta = [],
    ): JsonResponse {
        return response()->json(array_merge([
            'status' => 'success',
            'heading' => 'Success',
            'intent' => 'edit',
            'message' => $message,
            'record' => $record,
            'table' => $table,
            'reloadPage' => $reloadPage,
        ], $meta));
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public function failed(
        string $message,
        int $status = 400,
        string $heading = 'Error',
        array $errors = [],
    ): JsonResponse {
        $payload = [
            'status' => 'error',
            'heading' => $heading,
            'message' => $message,
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }
}
