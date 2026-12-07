<?php

namespace Sario\CrudDataTable;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Sario\CrudDataTable\Support\Action;
use Sario\CrudDataTable\Support\Column;
use Sario\CrudDataTable\Support\Filter;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Facades\DataTables;

abstract class CrudDataTable
{
    abstract public function query(Request $request): Builder;

    /**
     * @return array<int, Column>
     */
    abstract public function columns(): array;

    public function tableId(): string
    {
        $base = class_basename(static::class);
        $clean = preg_replace('/DataTable$/i', '', $base) ?: $base;

        return Str::kebab($clean).'-table';
    }

    public function ajaxUrl(): string
    {
        return request()->url();
    }

    /**
     * Return fluent Filter objects or associative filter definitions.
     *
     * @return array<int|string, Filter|array<string, mixed>>
     */
    public function filters(): array
    {
        return [];
    }

    /**
     * Header toolbar actions (e.g. Action::create(...)).
     *
     * @return array<int, Action>
     */
    public function headerActions(): array
    {
        return [];
    }

    /**
     * Bulk row selection actions (requires Column::checkbox() in columns()).
     *
     * @return array<int, Action>
     */
    public function bulkActions(): array
    {
        return [];
    }

    /**
     * Default sort column index & direction.
     *
     * @return array{0: int, 1: string}
     */
    public function defaultOrder(): array
    {
        foreach ($this->columns() as $idx => $col) {
            if ($col->orderable) {
                return [$idx, 'desc'];
            }
        }

        return [0, 'desc'];
    }

    public function searchPlaceholder(): string
    {
        return 'Search records...';
    }

    public function emptyTitle(): string
    {
        return 'No matching records found';
    }

    public function emptySubtitle(): string
    {
        return 'Try adjusting your search or filter criteria.';
    }

    public function pageLength(): int
    {
        return (int) config('crud-datatable.default_page_length', 25);
    }

    public function stateSave(): bool
    {
        return (bool) config('crud-datatable.state_save', true);
    }

    public function stickyHeader(): bool
    {
        return (bool) config('crud-datatable.sticky_header', true);
    }

    public function columnToggle(): bool
    {
        return (bool) config('crud-datatable.column_toggle', true);
    }

    /**
     * When true, waits for explicit Search button click / Enter key instead of live debounced input.
     */
    public function manualSearch(): bool
    {
        return false;
    }

    /**
     * @return array<int, string>
     */
    public function exports(): array
    {
        return (array) config('crud-datatable.exports', ['csv', 'excel', 'print', 'copy']);
    }

    protected function applyToolbarFilters(Builder $query, Request $request): Builder
    {
        foreach ($this->filters() as $key => $filter) {
            if ($filter instanceof Filter) {
                $filter->apply($query, $request);
            } elseif (is_string($key) && is_array($filter)) {
                $param = "filter_{$key}";
                if ($request->filled($param)) {
                    $val = trim((string) $request->input($param));
                    if ($val !== '') {
                        $query->where($key, '=', $val);
                    }
                }
            }
        }

        return $query;
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table;
    }

    /**
     * Render the Blade view, server-side DataTable JSON, or CSV/Excel export stream from a single route.
     *
     * @param  array<string, mixed>  $viewData
     */
    public function render(string $view, array $viewData = [], ?Request $request = null): View|JsonResponse|StreamedResponse
    {
        $request ??= request();

        if ($request->filled('cdt_export')) {
            return $this->exportResponse($request, (string) $request->query('cdt_export'));
        }

        if ($request->boolean('cdt_ajax') || $request->filled('draw') || $request->ajax()) {
            return $this->toJson($request);
        }

        return view($view, array_merge($viewData, [
            'table' => $this,
            'dataTable' => $this,
        ]));
    }

    public function toJson(Request $request): JsonResponse|StreamedResponse
    {
        if ($request->filled('cdt_export')) {
            return $this->exportResponse($request, (string) $request->query('cdt_export'));
        }

        $builder = $this->applyToolbarFilters($this->query($request), $request);

        /** @var EloquentDataTable $eloquentTable */
        $eloquentTable = DataTables::eloquent($builder);

        $eloquentTable->setRowId(fn ($row): string => $row instanceof Model ? (string) $row->getKey() : (string) ($row->id ?? ''));

        if ($this->hasColumnType('index')) {
            $eloquentTable->addIndexColumn();
        }

        if ($this->hasColumnType('checkbox')) {
            $checkboxCol = $this->findColumnByType('checkbox');
            if ($checkboxCol !== null) {
                $eloquentTable->addColumn($checkboxCol->data, function ($row): string {
                    $id = $row instanceof Model ? $row->getKey() : ($row->id ?? '');

                    return '<input type="checkbox" class="cdt-row-checkbox" value="'.e((string) $id).'" aria-label="Select row" />';
                });
            }
        }

        return $this->configure($eloquentTable)->toJson();
    }

    public function exportResponse(Request $request, string $format = 'csv'): StreamedResponse
    {
        $format = strtolower($format);
        $exportColumns = array_values(array_filter(
            $this->columns(),
            fn (Column $col): bool => $col->exportable && ! in_array($col->type, ['checkbox', 'actions'], true)
        ));

        $maxRows = max(100, (int) config('crud-datatable.max_export_rows', 10000));

        $exportRequest = clone $request;
        $exportRequest->merge([
            'draw' => 1,
            'start' => 0,
            'length' => $maxRows,
        ]);
        $exportRequest->query->remove('cdt_export');

        /** @var JsonResponse $jsonRes */
        $jsonRes = $this->toJson($exportRequest);
        /** @var array<string, mixed> $payload */
        $payload = $jsonRes->getData(true);
        /** @var array<int, array<string, mixed>> $rows */
        $rows = (array) ($payload['data'] ?? []);

        $filenameBase = $this->tableId().'-'.now()->format('Y-m-d-His');

        if ($format === 'excel') {
            return response()->streamDownload(function () use ($exportColumns, $rows): void {
                echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
                echo "<?mso-application progid=\"Excel.Sheet\"?>\n";
                echo "<Workbook xmlns=\"urn:schemas-microsoft-com:office:spreadsheet\" xmlns:ss=\"urn:schemas-microsoft-com:office:spreadsheet\">\n";
                echo "<Styles><Style ss:ID=\"hdr\"><Font ss:Bold=\"1\"/></Style></Styles>\n";
                echo "<Worksheet ss:Name=\"Export\"><Table>\n<Row>";
                foreach ($exportColumns as $col) {
                    $title = htmlspecialchars($col->title, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                    echo "<Cell ss:StyleID=\"hdr\"><Data ss:Type=\"String\">{$title}</Data></Cell>";
                }
                echo "</Row>\n";

                foreach ($rows as $row) {
                    echo '<Row>';
                    foreach ($exportColumns as $col) {
                        $raw = (string) ($row[$col->data] ?? '');
                        $clean = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                        $escaped = htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                        echo "<Cell><Data ss:Type=\"String\">{$escaped}</Data></Cell>";
                    }
                    echo "</Row>\n";
                }

                echo '</Table></Worksheet></Workbook>';
            }, "{$filenameBase}.xls", [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            ]);
        }

        return response()->streamDownload(function () use ($exportColumns, $rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, array_map(fn (Column $c): string => $c->title, $exportColumns));

            foreach ($rows as $row) {
                $line = [];
                foreach ($exportColumns as $col) {
                    $raw = (string) ($row[$col->data] ?? '');
                    $line[] = trim(html_entity_decode(strip_tags($raw), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }
                fputcsv($out, $line);
            }

            fclose($out);
        }, "{$filenameBase}.csv", [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function toConfig(): array
    {
        $normalizedFilters = [];
        foreach ($this->filters() as $key => $filter) {
            if ($filter instanceof Filter) {
                $normalizedFilters[] = $filter->toArray();
            } elseif (is_string($key) && is_array($filter)) {
                $normalizedFilters[] = [
                    'key' => $key,
                    'label' => (string) ($filter['label'] ?? Str::headline($key)),
                    'type' => (string) ($filter['type'] ?? 'select'),
                    'options' => (array) ($filter['options'] ?? []),
                    'placeholder' => $filter['placeholder'] ?? null,
                    'default' => $filter['default'] ?? '',
                ];
            }
        }

        $tableId = $this->tableId();

        return [
            'id' => $tableId,
            'ajaxUrl' => $this->ajaxUrl(),
            'columns' => array_map(fn (Column $col): array => $col->toArray(), $this->columns()),
            'filters' => $normalizedFilters,
            'headerActions' => array_map(
                fn (Action $a): array => $a->forTable($tableId)->toArray(),
                $this->headerActions()
            ),
            'bulkActions' => array_map(
                fn (Action $a): array => $a->forTable($tableId)->toArray(),
                $this->bulkActions()
            ),
            'defaultOrder' => $this->defaultOrder(),
            'pageLength' => $this->pageLength(),
            'lengthMenu' => (array) config('crud-datatable.length_menu', [10, 15, 25, 50, 100, -1]),
            'stateSave' => $this->stateSave(),
            'stateTtl' => (int) config('crud-datatable.state_ttl_seconds', 86400),
            'stickyHeader' => $this->stickyHeader(),
            'columnToggle' => $this->columnToggle(),
            'manualSearch' => $this->manualSearch(),
            'exports' => $this->exports(),
            'searchPlaceholder' => $this->searchPlaceholder(),
            'emptyTitle' => $this->emptyTitle(),
            'emptySubtitle' => $this->emptySubtitle(),
            'notifications' => (string) config('crud-datatable.notifications', 'auto'),
            'errorInspector' => (bool) config('crud-datatable.server_error_inspector', false),
        ];
    }

    public static function badge(string $label, string $color = 'slate'): string
    {
        $normalized = match ($color) {
            'emerald', 'success', 'active', 'approved', 'completed', 'paid' => 'success',
            'amber', 'warning', 'pending', 'partial', 'renewing' => 'warning',
            'rose', 'danger', 'failed', 'rejected', 'suspended', 'expired' => 'danger',
            'indigo', 'info', 'refunded', 'hold', 'primary' => 'info',
            'cyan', 'promo' => 'cyan',
            default => 'slate',
        };

        $escaped = e($label);

        return "<span class=\"cdt-badge cdt-badge-{$normalized}\"><span class=\"cdt-badge-dot\"></span>{$escaped}</span>";
    }

    public static function booleanBadge(bool $state, string $trueText = 'Active', string $falseText = 'Inactive'): string
    {
        return self::badge($state ? $trueText : $falseText, $state ? 'success' : 'danger');
    }

    /**
     * Render a row action button group cleanly.
     *
     * @param  array<int, Action|Htmlable|string>  $actions
     */
    public static function rowActions(array $actions): string
    {
        $html = '<div class="cdt-action-group">';
        foreach ($actions as $action) {
            if ($action instanceof Htmlable) {
                $html .= $action->toHtml();
            } else {
                $html .= (string) $action;
            }
        }
        $html .= '</div>';

        return $html;
    }

    protected function hasColumnType(string $type): bool
    {
        return $this->findColumnByType($type) !== null;
    }

    protected function findColumnByType(string $type): ?Column
    {
        foreach ($this->columns() as $col) {
            if ($col->type === $type) {
                return $col;
            }
        }

        return null;
    }
}
