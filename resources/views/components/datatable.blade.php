@props([
    'table',
    'title' => null,
    'subtitle' => null,
    'theme' => null,
])

@php
    /** @var array<string, mixed> $config */
    $config = $table instanceof \Sario\CrudDataTable\CrudDataTable ? $table->toConfig() : (array) $table;
    $resolvedTheme = $theme ?: config('crud-datatable.theme', 'tailwind-auto');
    $tableId = $config['id'] ?? 'crud-datatable';
@endphp

@if(config('crud-datatable.auto_inject_assets', true))
    @once
        @include('crud-datatable::partials.styles')
        @include('crud-datatable::partials.scripts')
    @endonce
@endif

<div
    id="{{ $tableId }}-container"
    class="cdt-card"
    data-cdt-theme="{{ $resolvedTheme }}"
    data-cdt-table="{{ json_encode($config, JSON_UNESCAPED_UNICODE) }}"
>
    {{-- Top Header & Controls Toolbar --}}
    <div class="cdt-toolbar">
        <div>
            @if($title)
                <h3 class="cdt-title">{{ $title }}</h3>
            @endif
            @if($subtitle)
                <p class="cdt-subtitle">{{ $subtitle }}</p>
            @endif
            <div class="cdt-meta-line">
                <span>Showing <strong data-cdt-records-filtered>0</strong> records</span>
                <span data-cdt-loading style="display:none; color: var(--cdt-accent); font-weight:600;">
                    ● Syncing...
                </span>
            </div>
        </div>

        <div class="cdt-controls">
            {{-- Global Search --}}
            <div class="cdt-search-wrap">
                <svg class="cdt-search-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 19l-4-4m1.5-4.5a6 6 0 11-12 0 6 6 0 0112 0z" />
                </svg>
                <input
                    type="search"
                    class="cdt-input cdt-search-input"
                    data-cdt-search
                    placeholder="{{ $config['searchPlaceholder'] ?? 'Search records...' }}"
                    aria-label="Search records"
                />
            </div>

            {{-- Declarative Toolbar Filters --}}
            @foreach(($config['filters'] ?? []) as $filter)
                @php
                    $fKey = $filter['key'] ?? '';
                    $fType = $filter['type'] ?? 'select';
                @endphp
                @if($fType === 'select')
                    <select class="cdt-select" data-cdt-filter="{{ $fKey }}" aria-label="{{ $filter['label'] ?? $fKey }}">
                        <option value="">{{ $filter['label'] ?? $fKey }}</option>
                        @foreach(($filter['options'] ?? []) as $optVal => $optLabel)
                            <option value="{{ $optVal }}" @selected((string) ($filter['default'] ?? '') === (string) $optVal)>{{ $optLabel }}</option>
                        @endforeach
                    </select>
                @elseif($fType === 'date')
                    <input
                        type="date"
                        class="cdt-input"
                        data-cdt-filter="{{ $fKey }}"
                        title="{{ $filter['label'] ?? $fKey }}"
                    />
                @elseif($fType === 'date_range')
                    <div class="cdt-date-range" title="{{ $filter['label'] ?? $fKey }}">
                        <input type="date" class="cdt-input" data-cdt-filter="{{ $fKey }}_from" aria-label="{{ ($filter['label'] ?? $fKey).' From' }}" />
                        <span style="color:var(--cdt-text-muted);font-size:0.72rem;">→</span>
                        <input type="date" class="cdt-input" data-cdt-filter="{{ $fKey }}_to" aria-label="{{ ($filter['label'] ?? $fKey).' To' }}" />
                    </div>
                @else
                    <input
                        type="text"
                        class="cdt-input"
                        data-cdt-filter="{{ $fKey }}"
                        placeholder="{{ $filter['placeholder'] ?? $filter['label'] ?? $fKey }}"
                    />
                @endif
            @endforeach

            @if(!empty($config['manualSearch']))
                <button type="button" class="cdt-btn cdt-btn-primary" data-cdt-btn-search>Search</button>
            @endif

            @if(!empty($config['filters']))
                <button type="button" class="cdt-btn" data-cdt-btn-clear title="Reset all filters">Reset</button>
            @endif

            {{-- Per-Page Selector --}}
            <select class="cdt-select" data-cdt-length aria-label="Rows per page">
                @foreach(($config['lengthMenu'] ?? [10, 25, 50, 100]) as $len)
                    <option value="{{ $len }}" @selected((int) ($config['pageLength'] ?? 25) === (int) $len)>
                        {{ (int) $len === -1 ? 'All' : $len.' / page' }}
                    </option>
                @endforeach
            </select>

            {{-- Column Visibility Toggle --}}
            @if(!empty($config['columnToggle']))
                <div class="cdt-dropdown" data-cdt-dropdown>
                    <button type="button" class="cdt-btn" data-cdt-dropdown-toggle title="Toggle Columns">
                        <svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h14v12H3V4zm4.66 0v12m4.68-12v12" />
                        </svg>
                        <span>Columns</span>
                    </button>
                    <div class="cdt-dropdown-menu" data-cdt-colvis-menu></div>
                </div>
            @endif

            {{-- Export Dropdown --}}
            @if(!empty($config['exports']))
                <div class="cdt-dropdown" data-cdt-dropdown>
                    <button type="button" class="cdt-btn" data-cdt-dropdown-toggle title="Export Data">
                        <svg class="cdt-icon" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 3v9m0 0l-3.5-3.5M10 12l3.5-3.5M4 15.5h12" />
                        </svg>
                        <span>Export</span>
                    </button>
                    <div class="cdt-dropdown-menu">
                        @if(in_array('csv', $config['exports'], true))
                            <button type="button" class="cdt-dropdown-item" data-cdt-export="csv">📄 Export CSV</button>
                        @endif
                        @if(in_array('excel', $config['exports'], true))
                            <button type="button" class="cdt-dropdown-item" data-cdt-export="excel">📊 Export Excel (.xls)</button>
                        @endif
                        @if(in_array('print', $config['exports'], true))
                            <button type="button" class="cdt-dropdown-item" data-cdt-export="print">🖨️ Print Table</button>
                        @endif
                        @if(in_array('copy', $config['exports'], true))
                            <button type="button" class="cdt-dropdown-item" data-cdt-export="copy">📋 Copy Rows</button>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Refresh Button --}}
            <button type="button" class="cdt-btn" data-cdt-refresh title="Refresh table">
                <svg class="cdt-icon" data-cdt-refresh-icon viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 10a6 6 0 0110.3-4.2L16 4v4.5h-4.5l1.6-1.6A4.2 4.2 0 1014.2 12" />
                </svg>
            </button>

            {{-- Header Actions (e.g. Action::create(...)) --}}
            @foreach(($config['headerActions'] ?? []) as $hAction)
                <button
                    type="button"
                    class="cdt-btn cdt-btn-{{ $hAction['color'] ?? 'primary' }}"
                    data-cdt-trigger="{{ $hAction['type'] ?? 'modal' }}"
                    data-cdt-options="{{ json_encode($hAction, JSON_UNESCAPED_UNICODE) }}"
                >
                    <span>{{ $hAction['label'] ?? 'Create' }}</span>
                </button>
            @endforeach

            {{ $toolbar ?? '' }}
        </div>
    </div>

    {{-- Bulk Selection Bar --}}
    @if(!empty($config['bulkActions']))
        <div class="cdt-bulk-bar" data-cdt-bulk-bar style="display:none;">
            <div>
                <strong data-cdt-selected-count>0</strong> record(s) selected
                <button type="button" class="cdt-btn cdt-btn-sm cdt-btn-ghost" data-cdt-clear-selection>Clear</button>
            </div>
            <div class="cdt-action-group">
                @foreach($config['bulkActions'] as $bAction)
                    <button
                        type="button"
                        class="cdt-btn cdt-btn-sm cdt-btn-{{ $bAction['color'] ?? 'danger' }}"
                        data-cdt-bulk-trigger="{{ json_encode($bAction, JSON_UNESCAPED_UNICODE) }}"
                    >
                        {{ $bAction['label'] ?? 'Apply' }}
                    </button>
                @endforeach
            </div>
        </div>
    @endif

    {{-- Main Scrollable Table --}}
    <div class="cdt-table-scroll {{ !empty($config['stickyHeader']) ? 'cdt-sticky-header' : '' }}" data-cdt-scroll>
        <table id="{{ $tableId }}" class="cdt-table">
            <thead data-cdt-thead></thead>
            <tbody data-cdt-tbody></tbody>
        </table>
    </div>

    {{-- Footer Summary & Pagination --}}
    <div class="cdt-footer">
        <div data-cdt-page-summary>Showing 0 to 0 of 0 entries</div>
        <div class="cdt-pagination" data-cdt-pagination></div>
    </div>
</div>
