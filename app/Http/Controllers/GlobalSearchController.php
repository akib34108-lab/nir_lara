<?php

namespace App\Http\Controllers;

use App\Models\Building;
use App\Models\Client;
use App\Models\Employee;
use App\Models\Equipment;
use App\Models\Material;
use App\Models\Projects;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\ShareHolders;
use App\Models\Sites;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class GlobalSearchController extends Controller
{
    private const SOURCES = [
        [
            'label' => 'Users',
            'permission' => 'users-list',
            'model' => User::class,
            'search_fields' => ['name', 'email'],
            'title_fields' => ['name'],
            'detail_fields' => ['email'],
            'index_route' => 'users-list.index',
        ],
        [
            'label' => 'Projects',
            'permission' => 'projects-list',
            'model' => Projects::class,
            'search_fields' => ['project_code', 'project_name', 'city'],
            'title_fields' => ['project_name'],
            'detail_fields' => ['project_code', 'city'],
            'index_route' => 'projects.index',
            'detail_route' => 'projects.show',
            'view_permissions' => ['projects-view'],
        ],
        [
            'label' => 'Clients',
            'permission' => 'clients-list',
            'model' => Client::class,
            'search_fields' => ['client_code', 'name', 'company_name', 'email', 'phone'],
            'title_fields' => ['name'],
            'detail_fields' => ['company_name', 'email', 'client_code'],
            'index_route' => 'clients.index',
            'detail_route' => 'clients.show',
            'view_permissions' => ['clients-view'],
        ],
        [
            'label' => 'Sites',
            'permission' => 'sites-list',
            'model' => Sites::class,
            'search_fields' => ['project_code', 'project_name', 'city', 'district'],
            'title_fields' => ['project_name'],
            'detail_fields' => ['project_code', 'city'],
            'index_route' => 'sites.index',
            'detail_route' => 'sites.show',
            'view_permissions' => ['sites-view', 'projects-view'],
        ],
        [
            'label' => 'Buildings',
            'permission' => 'buildings-list',
            'model' => Building::class,
            'search_fields' => ['name', 'code', 'building_type'],
            'title_fields' => ['name'],
            'detail_fields' => ['code', 'building_type'],
            'index_route' => 'buildings.index',
            'detail_route' => 'buildings.show',
            'view_permissions' => ['buildings-view'],
        ],
        [
            'label' => 'Employees',
            'permission' => 'employees-list',
            'model' => Employee::class,
            'search_fields' => ['employee_code', 'first_name', 'last_name', 'email', 'phone'],
            'title_fields' => ['first_name', 'last_name'],
            'detail_fields' => ['employee_code', 'email'],
            'index_route' => 'employees.index',
            'detail_route' => 'employees.show',
            'view_permissions' => ['employees-view'],
        ],
        [
            'label' => 'Shareholders',
            'permission' => 'shareholder-view',
            'model' => ShareHolders::class,
            'search_fields' => ['shareholder_code', 'name', 'email', 'phone'],
            'title_fields' => ['name'],
            'detail_fields' => ['shareholder_code', 'email'],
            'index_route' => 'share-holders.index',
            'detail_route' => 'share-holders.show',
            'view_permissions' => ['shareholder-view'],
        ],
        [
            'label' => 'Materials',
            'permission' => 'materials-list',
            'model' => Material::class,
            'search_fields' => ['material_code', 'name', 'unit'],
            'title_fields' => ['name'],
            'detail_fields' => ['material_code', 'unit'],
            'index_route' => 'materials.index',
        ],
        [
            'label' => 'Suppliers',
            'permission' => 'supplier-list',
            'model' => Supplier::class,
            'search_fields' => ['supplier_code', 'company_name', 'contact_person', 'email', 'phone'],
            'title_fields' => ['company_name'],
            'detail_fields' => ['supplier_code', 'contact_person'],
            'index_route' => 'suppliers.index',
        ],
        [
            'label' => 'Equipment',
            'permission' => 'equipment-list',
            'model' => Equipment::class,
            'search_fields' => ['equipment_code', 'name', 'brand', 'model', 'serial_number'],
            'title_fields' => ['name'],
            'detail_fields' => ['equipment_code', 'brand', 'model'],
            'index_route' => 'equipment.index',
            'detail_route' => 'equipment.show',
            'view_permissions' => ['equipment-view'],
        ],
        [
            'label' => 'Purchase Requests',
            'permission' => 'purchase-request-list',
            'model' => PurchaseRequest::class,
            'search_fields' => ['request_number', 'purpose', 'status'],
            'title_fields' => ['request_number'],
            'detail_fields' => ['purpose', 'status'],
            'index_route' => 'purchase-requests.index',
            'detail_route' => 'purchase-requests.show',
            'view_permissions' => ['purchase-request-list'],
        ],
        [
            'label' => 'Purchase Orders',
            'permission' => 'purchase-order-list',
            'model' => PurchaseOrder::class,
            'search_fields' => ['po_number', 'status', 'payment_terms'],
            'title_fields' => ['po_number'],
            'detail_fields' => ['status', 'payment_terms'],
            'index_route' => 'purchase-orders.index',
            'detail_route' => 'purchase-orders.show',
            'view_permissions' => ['purchase-order-list'],
        ],
        [
            'label' => 'Roles',
            'permission' => 'roles-list',
            'model' => Role::class,
            'search_fields' => ['name'],
            'title_fields' => ['name'],
            'detail_fields' => ['guard_name'],
            'index_route' => 'roles.index',
        ],
        [
            'label' => 'Permissions',
            'permission' => 'permissions-list',
            'model' => Permission::class,
            'search_fields' => ['name'],
            'title_fields' => ['name'],
            'detail_fields' => ['guard_name'],
            'index_route' => 'permissions.index',
        ],
    ];

    public function index(Request $request): View
    {
        $request->merge(['q' => trim((string) $request->input('q'))]);
        $term = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ])['q'];
        $pattern = '%'.$term.'%';
        $groups = collect();

        foreach (self::SOURCES as $source) {
            if (! $request->user()->can($source['permission'])) {
                continue;
            }

            $model = $source['model'];
            $records = $model::query()
                ->where(function (Builder $query) use ($source, $pattern): void {
                    foreach ($source['search_fields'] as $index => $field) {
                        $method = $index === 0 ? 'where' : 'orWhere';
                        $query->{$method}($field, 'like', $pattern);
                    }
                })
                ->orderByDesc('id')
                ->limit(5)
                ->get(array_values(array_unique(array_merge(
                    ['id'],
                    $source['search_fields'],
                    $source['title_fields'],
                    $source['detail_fields']
                ))));

            if ($records->isEmpty()) {
                continue;
            }

            $groups->push([
                'label' => $source['label'],
                'items' => $records->map(fn ($record): array => $this->formatResult($record, $source, $term, $request)),
            ]);
        }

        return view('global-search.index', [
            'groups' => $groups,
            'resultCount' => $groups->sum(fn (array $group): int => $group['items']->count()),
            'term' => $term,
        ]);
    }

    private function formatResult(Model $record, array $source, string $term, Request $request): array
    {
        $title = $this->fieldValues($record, $source['title_fields'])->join(' ');
        $details = $this->fieldValues($record, $source['detail_fields'])->join(' · ');
        $canViewRecord = isset($source['detail_route'])
            && collect($source['view_permissions'] ?? [])
                ->contains(fn (string $permission): bool => $request->user()->can($permission));
        $url = $canViewRecord
            ? route($source['detail_route'], $record->getKey())
            : route($source['index_route'], ['search' => $term]);

        return [
            'title' => $title !== '' ? $title : $source['label'].' #'.$record->getKey(),
            'details' => $details,
            'url' => $url,
        ];
    }

    private function fieldValues(Model $record, array $fields): Collection
    {
        return collect($fields)
            ->map(fn (string $field) => $record->getAttribute($field))
            ->filter(fn ($value): bool => is_scalar($value) && trim((string) $value) !== '')
            ->map(fn ($value): string => (string) $value)
            ->unique()
            ->values();
    }
}
