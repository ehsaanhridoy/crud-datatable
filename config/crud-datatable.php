<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default UI Theme Preset
    |--------------------------------------------------------------------------
    |
    | Supported themes:
    | - "tailwind-auto": Adapts automatically to `.dark` class on <html> or OS preference
    | - "tailwind-dark": Sleek dark glassmorphic fintech/SaaS theme
    | - "tailwind-light": Clean modern light SaaS theme
    | - "bootstrap5": Native Bootstrap 5 table, button, form, and modal styling
    |
    */
    'theme' => env('CRUD_DATATABLE_THEME', 'tailwind-auto'),

    /*
    |--------------------------------------------------------------------------
    | Auto-Inject CSS & JS Assets
    |--------------------------------------------------------------------------
    |
    | When true, `<x-crud-datatable />` automatically injects the package's
    | zero-jQuery CSS and JS assets once per page with zero npm build required.
    | Set to false if you prefer placing `@crudDatatableStyles` and
    | `@crudDatatableScripts` manually in your master layout.
    |
    */
    'auto_inject_assets' => (bool) env('CRUD_DATATABLE_AUTO_ASSETS', true),

    /*
    |--------------------------------------------------------------------------
    | Package Asset & Helper Route Prefix
    |--------------------------------------------------------------------------
    */
    'route_prefix' => env('CRUD_DATATABLE_ROUTE_PREFIX', '_crud-datatable'),

    /*
    |--------------------------------------------------------------------------
    | Table Pagination & State Defaults
    |--------------------------------------------------------------------------
    */
    'default_page_length' => (int) env('CRUD_DATATABLE_PAGE_LENGTH', 25),

    'length_menu' => [10, 15, 25, 50, 100, -1],

    'state_save' => true,

    'state_ttl_seconds' => 86400, // 24 hours in localStorage

    'sticky_header' => true,

    'sticky_actions' => true,

    'column_toggle' => true,

    /*
    |--------------------------------------------------------------------------
    | Export Formats
    |--------------------------------------------------------------------------
    |
    | Enabled export actions in the toolbar Export menu.
    | Supported: "csv", "excel", "print", "copy"
    |
    */
    'exports' => ['csv', 'excel', 'print', 'copy'],

    'max_export_rows' => (int) env('CRUD_DATATABLE_MAX_EXPORT_ROWS', 10000),

    /*
    |--------------------------------------------------------------------------
    | Notifications & Confirmations Driver
    |--------------------------------------------------------------------------
    |
    | - "auto": Uses SweetAlert2 (`window.Swal`) or Toastr (`window.toastr`)
    |           if detected on the page; falls back to built-in CrudToast/CrudConfirm.
    | - "builtin": Always uses the package's built-in modern Toast & Confirm dialogs.
    |
    */
    'notifications' => env('CRUD_DATATABLE_NOTIFICATIONS', 'auto'),

    /*
    |--------------------------------------------------------------------------
    | 500 Server Exception Inspector Modal
    |--------------------------------------------------------------------------
    |
    | When enabled (recommended only when APP_DEBUG=true), AJAX 500 errors
    | display a rich developer modal with Exception class, message, file:line,
    | and stack trace. Automatically disabled in production when APP_DEBUG=false.
    |
    */
    'server_error_inspector' => (bool) env('CRUD_DATATABLE_ERROR_INSPECTOR', env('APP_DEBUG', false)),

];
