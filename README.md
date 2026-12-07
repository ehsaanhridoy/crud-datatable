# Sario CrudDataTable — Zero-jQuery Server-Side DataTable & AJAX Modal CRUD for Laravel

[![Latest Version on Packagist](https://img.shields.io/packagist/v/sario/crud-datatable.svg?style=flat-square)](https://packagist.org/packages/sario/crud-datatable)
[![Total Downloads](https://img.shields.io/packagist/dt/sario/crud-datatable.svg?style=flat-square)](https://packagist.org/packages/sario/crud-datatable)
[![License](https://img.shields.io/packagist/l/sario/crud-datatable.svg?style=flat-square)](LICENSE)

**CrudDataTable** (`sario/crud-datatable`) is a **zero-jQuery, dual-theme (Tailwind Light/Dark & Bootstrap 5) Server-Side DataTable and AJAX Modal CRUD suite** for Laravel 11, 12, and 13 powered by `yajra/laravel-datatables-oracle`.

Build modern DataTables with **fluent PHP `Column` / `Filter` / `Action` builders**, **1-click AJAX Create/Edit/View Modals**, **inline `422` validation**, **Soft & Force Delete dialogs**, **Bulk Selection Actions**, **CSV/Excel/Print/Copy exports**, **Column Visibility**, **Pinned Action Columns**, **24-hour `localStorage` state & scroll restoration**, and **Livewire 3 integration** — with **zero `npm` build or jQuery required**.

---

## Key Features

- **Zero jQuery, Zero NPM Build Required:** Assets load automatically (`/_crud-datatable/crud-datatable.css` & `.js`) when `<x-crud-datatable />` renders.
- **Dual-Theme Design System:** Supports `tailwind-auto` (adapts to `.dark` & OS dark mode), `tailwind-dark`, `tailwind-light`, and `bootstrap5`.
- **Single-Roundtrip AJAX Modal CRUD:** Open Create/Edit/View modals via `Action::create()`, `Action::edit()`, `Action::view()` and controller helpers `$this->createModal()` / `$this->editModal()`, submit multipart forms (including file uploads), display inline Laravel `422` field errors, preserve scroll offset, and pulse-highlight saved rows.
- **Confirmed Mutations, Soft/Force Delete & Bulk Actions:** Clean fluent actions (`Action::execute()`, `Action::delete()->allowForceDelete()`, `Action::bulkDelete()`).
- **Server-Side Exports & Column Toggle:** Export all filtered records to **CSV** (UTF-8 BOM Unicode-ready), **Excel (`.xls`)**, **Print**, or **Clipboard**, and toggle visible columns dynamically.
- **State & Scroll Restoration:** Persists page size, sort, hidden columns, and filters in `localStorage`, and restores exact page & scroll position after navigating via `Action::link()`.
- **500 Exception Inspector (Dev Mode):** Displays a formatted Laravel exception & stack trace modal during local development (`APP_DEBUG=true`).
- **Auto-Bridges SweetAlert2 / Toastr:** Automatically uses `window.Swal` or `window.toastr` if detected on the page, or its own sleek built-in `CrudDataTable.toast` & `CrudDataTable.confirm` UI.

---

## Installation

```bash
composer require sario/crud-datatable
```

*(Optional)* Publish the configuration file:

```bash
php artisan vendor:publish --tag="crud-datatable-config"
```

---

## 3-Minute Quick Start

### 1. Generate a DataTable Class

```bash
php artisan make:crud-datatable UsersDataTable --model=User --crud
```

Edit `app/DataTables/UsersDataTable.php`:

```php
<?php

namespace App\DataTables;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Sario\CrudDataTable\CrudDataTable;
use Sario\CrudDataTable\Support\Action;
use Sario\CrudDataTable\Support\Column;
use Sario\CrudDataTable\Support\Filter;
use Yajra\DataTables\EloquentDataTable;

class UsersDataTable extends CrudDataTable
{
    public function headerActions(): array
    {
        return [
            Action::create(route('users.create'), 'New User')
                ->heading('Create New User')
                ->width('md'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            Action::bulkDelete(route('users.bulk-destroy')),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', 'All Statuses', [
                'active' => 'Active',
                'suspended' => 'Suspended',
            ]),
            Filter::dateRange('created_at', 'Joined Date'),
        ];
    }

    public function columns(): array
    {
        return [
            Column::checkbox(),
            Column::index(),
            Column::make('name', 'Name'),
            Column::make('email', 'Email')->mono(),
            Column::make('status', 'Status')->align('center'),
            Column::make('created_at', 'Joined'),
            Column::actions(),
        ];
    }

    public function query(Request $request): Builder
    {
        return User::query()->select('users.*');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table
            ->editColumn('status', fn (User $u): string => self::badge(ucfirst($u->status), $u->status))
            ->editColumn('created_at', fn (User $u): string => $u->created_at?->format('M d, Y') ?? '—')
            ->addColumn('actions', fn (User $u): string => self::rowActions([
                Action::view(route('users.show', $u)),
                Action::edit(route('users.edit', $u), record: $u->id)->heading("Edit {$u->name}"),
                Action::execute(route('users.toggle', $u), 'Toggle')->color('success')->confirm('Toggle user status?'),
                Action::delete(route('users.destroy', $u))->allowForceDelete(),
            ]))
            ->rawColumns(['_select', 'status', 'actions']);
    }
}
```

### 2. Wire Your Controller

Add the `HandlesAjaxCrud` trait to your controller:

```php
<?php

namespace App\Http\Controllers;

use App\DataTables\UsersDataTable;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Sario\CrudDataTable\Concerns\HandlesAjaxCrud;

class UserController extends Controller
{
    use HandlesAjaxCrud;

    public function index(UsersDataTable $dataTable)
    {
        // Serves the Blade view, DataTable AJAX JSON, and CSV/Excel exports from one route!
        return $dataTable->render('users.index');
    }

    public function create(): JsonResponse
    {
        return $this->createModal(
            heading: 'Create New User',
            view: 'users._form',
            data: ['user' => new User],
            submitUrl: route('users.store'),
            submitLabel: 'Create User',
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'unique:users,email'],
        ]);

        $user = User::query()->create($validated);

        return $this->createdResponse('User created successfully!', record: $user->id);
    }

    public function edit(User $user): JsonResponse
    {
        return $this->editModal(
            heading: "Edit {$user->name}",
            view: 'users._form',
            data: ['user' => $user],
            submitUrl: route('users.update', $user),
            record: $user->id,
        );
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', "unique:users,email,{$user->id}"],
        ]);

        $user->update($validated);

        return $this->updatedResponse('Changes saved!', record: $user->id);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        if ($this->wantsForceDelete($request)) {
            $user->forceDelete();
        } else {
            $user->delete();
        }

        return $this->deletedResponse('User deleted!', record: $user->id);
    }
}
```

### 3. Render in Blade (`resources/views/users/index.blade.php`)

```blade
<x-crud-datatable
    :table="$table"
    title="Platform Users"
    subtitle="Manage accounts, permissions, and status"
/>
```

Your modal form partial (`resources/views/users/_form.blade.php`) only needs the input fields:

```blade
<div class="space-y-4">
    <div>
        <label class="block text-xs font-semibold mb-1">Full Name</label>
        <input type="text" name="name" value="{{ $user->name }}" class="cdt-input w-full" required />
    </div>
    <div>
        <label class="block text-xs font-semibold mb-1">Email Address</label>
        <input type="email" name="email" value="{{ $user->email }}" class="cdt-input w-full" required />
    </div>
</div>
```

---

## Fluent `Action` Reference

| Factory Method | Purpose |
| :--- | :--- |
| `Action::create($url, $label = 'Create')` | Opens an AJAX Create modal (`intent: 'create'`) |
| `Action::edit($url, $label = 'Edit', record: $id)` | Opens an AJAX Edit modal (`intent: 'edit'`) |
| `Action::view($url, $label = 'View')` | Opens a read-only Details modal (`intent: 'view'`) |
| `Action::modal($url, $label)` | Opens a custom AJAX modal |
| `Action::execute($url, $label, $method = 'POST')` | Sends an AJAX mutation (`->confirm('...')` optional) |
| `Action::delete($url, $label = 'Delete')` | Confirmed AJAX `DELETE` (`->allowForceDelete()` optional) |
| `Action::link($url, $label = 'Open')` | Navigates to URL while saving current page & scroll offset |
| `Action::bulk($url, $label, $method = 'POST')` | Bulk action on selected checkbox rows |
| `Action::bulkDelete($url, $label = 'Delete Selected')` | Bulk delete on selected checkbox rows |

**Chainable Modifiers:** `->heading('...')`, `->width('sm|md|lg|xl|full')`, `->color('primary|secondary|success|warning|danger|ghost')`, `->icon('plus|edit|eye|trash|external')`, `->submitLabel('...')`, `->method('PUT')`, `->confirm('...')`, `->withoutConfirmation()`, `->allowForceDelete()`, `->data([...])`, `->tooltip('...')`.

---

## Themes (`Tailwind Light/Dark` & `Bootstrap 5`)

Set globally in `.env`:

```dotenv
# Options: tailwind-auto | tailwind-dark | tailwind-light | bootstrap5
CRUD_DATATABLE_THEME=tailwind-auto
```

Or override per table:

```blade
<x-crud-datatable :table="$table" theme="bootstrap5" />
```

---

## Livewire 3 & JavaScript SDK

```php
// Inside any Livewire 3 Component:
$this->dispatch('crud-datatable:reload', table: 'users-table');

// Or reload & pulse-highlight a specific saved record:
$this->dispatch('crud-datatable:record-saved', [
    'table' => 'users-table',
    'record' => $user->id,
    'intent' => 'edit',
]);
```

```js
// Clean JavaScript SDK:
CrudDataTable.reload('users-table', { highlightRecord: 42 });

CrudDataTable.modal.open({
    url: '/users/create',
    heading: 'Create User',
    width: 'md',
    intent: 'create',
});

CrudDataTable.execute({
    url: '/users/15/toggle',
    method: 'POST',
    confirmMessage: 'Toggle user status?',
    table: 'users-table',
});

CrudDataTable.destroy({
    url: '/users/15',
    allowForceDelete: true,
    table: 'users-table',
});

CrudDataTable.toast.success('Changes saved!');
```

---

## Testing

```bash
composer install
composer test
```

---

## License

The MIT License (MIT). Please see [LICENSE](LICENSE) for more information.
