<?php

namespace Sario\CrudDataTable\Tests\Feature;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;
use Sario\CrudDataTable\CrudDataTable;
use Sario\CrudDataTable\Facades\CrudResponse;
use Sario\CrudDataTable\Support\Action;
use Sario\CrudDataTable\Support\Column;
use Sario\CrudDataTable\Support\Filter;
use Sario\CrudDataTable\Tests\TestCase;
use Yajra\DataTables\EloquentDataTable;

class FakeCustomer extends Model
{
    protected $table = 'test_customers';

    protected $guarded = ['id'];
}

class FakeCustomersDataTable extends CrudDataTable
{
    public function ajaxUrl(): string
    {
        return '/customers';
    }

    public function headerActions(): array
    {
        return [
            Action::create('/customers/create', 'New Customer')
                ->heading('Create New Customer'),
        ];
    }

    public function bulkActions(): array
    {
        return [
            Action::bulkDelete('/customers/bulk-delete'),
        ];
    }

    public function filters(): array
    {
        return [
            Filter::select('status', 'All Statuses', [
                'active' => 'Active',
                'suspended' => 'Suspended',
            ]),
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
            Column::actions(),
        ];
    }

    public function query(Request $request): Builder
    {
        return FakeCustomer::query()->select('test_customers.*');
    }

    protected function configure(EloquentDataTable $table): EloquentDataTable
    {
        return $table
            ->editColumn('status', fn (FakeCustomer $c): string => self::badge(ucfirst($c->status), $c->status))
            ->addColumn('actions', fn (FakeCustomer $c): string => self::rowActions([
                Action::edit("/customers/{$c->id}/edit", record: $c->id)->heading('Edit Customer'),
                Action::execute("/customers/{$c->id}/toggle", 'Toggle')->confirm('Toggle status?'),
                Action::delete("/customers/{$c->id}")->allowForceDelete(),
            ]))
            ->rawColumns(['_select', 'status', 'actions']);
    }
}

class CrudDataTablePackageTest extends TestCase
{
    public function test_it_builds_fluent_config_and_renders_blade_component_across_themes(): void
    {
        $dt = new FakeCustomersDataTable;
        $config = $dt->toConfig();

        $this->assertSame('fake-customers-table', $config['id']);
        $this->assertCount(6, $config['columns']);
        $this->assertCount(1, $config['filters']);
        $this->assertCount(1, $config['headerActions']);
        $this->assertCount(1, $config['bulkActions']);

        $darkHtml = Blade::render('<x-crud-datatable :table="$dt" title="Customers" theme="tailwind-dark" />', ['dt' => $dt]);
        $this->assertStringContainsString('data-cdt-theme="tailwind-dark"', $darkHtml);
        $this->assertStringContainsString('Customers', $darkHtml);
        $this->assertStringContainsString('New Customer', $darkHtml);

        $bsHtml = Blade::render('<x-crud-datatable :table="$dt" theme="bootstrap5" />', ['dt' => $dt]);
        $this->assertStringContainsString('data-cdt-theme="bootstrap5"', $bsHtml);
    }

    public function test_it_serves_filtered_server_side_json_and_csv_excel_exports(): void
    {
        FakeCustomer::query()->create(['name' => 'Alice', 'email' => 'alice@example.com', 'status' => 'active']);
        FakeCustomer::query()->create(['name' => 'Bob', 'email' => 'bob@example.com', 'status' => 'suspended']);

        $dt = new FakeCustomersDataTable;

        $req = Request::create('/customers', 'GET', [
            'draw' => 1,
            'start' => 0,
            'length' => 25,
            'filter_status' => 'active',
        ]);

        /** @var JsonResponse $jsonRes */
        $jsonRes = $dt->toJson($req);
        $data = $jsonRes->getData(true);

        $this->assertSame(1, $data['recordsFiltered']);
        $this->assertSame('Alice', $data['data'][0]['name']);
        $this->assertStringContainsString('cdt-badge-success', $data['data'][0]['status']);
        $this->assertStringContainsString('data-cdt-trigger="modal"', $data['data'][0]['actions']);

        $csvRes = $dt->exportResponse($req, 'csv');
        ob_start();
        $csvRes->sendContent();
        $csvOutput = (string) ob_get_clean();

        $this->assertStringContainsString('Name,Email,Status', $csvOutput);
        $this->assertStringContainsString('Alice,alice@example.com,Active', $csvOutput);
        $this->assertStringNotContainsString('Bob', $csvOutput);
        $this->assertStringNotContainsString('cdt-badge', $csvOutput);
    }

    public function test_crud_response_facade_and_asset_routes_work_cleanly(): void
    {
        $modalRes = CrudResponse::editModal(
            heading: 'Edit Customer',
            view: '<input type="text" name="name" />',
            submitUrl: '/customers/42',
            record: 42,
            width: 'lg',
        );

        $payload = $modalRes->getData(true);
        $this->assertSame('success', $payload['status']);
        $this->assertSame('Edit Customer', $payload['modal']['heading']);
        $this->assertSame('edit', $payload['modal']['intent']);
        $this->assertSame('lg', $payload['modal']['width']);

        $createdRes = CrudResponse::created('Customer saved!', record: 42, table: 'fake-customers-table');
        $this->assertSame(42, $createdRes->getData(true)['record']);

        $this->get('/_crud-datatable/crud-datatable.css')->assertOk()->assertSee('--cdt-accent');
        $this->get('/_crud-datatable/crud-datatable.js')->assertOk()->assertSee('SarioCrudDataTableLoaded');
    }

    public function test_make_datatable_artisan_command_generates_crud_datatable_class(): void
    {
        $generatedPath = app_path('DataTables/InvoicesDataTable.php');
        if (File::exists($generatedPath)) {
            File::delete($generatedPath);
        }

        $this->artisan('make:crud-datatable', [
            'name' => 'InvoicesDataTable',
            '--model' => 'Invoice',
            '--crud' => true,
            '--force' => true,
        ])->assertSuccessful();

        $this->assertFileExists($generatedPath);
        $contents = File::get($generatedPath);
        $this->assertStringContainsString('class InvoicesDataTable extends CrudDataTable', $contents);
        $this->assertStringContainsString('Action::create', $contents);

        File::delete($generatedPath);
    }
}
