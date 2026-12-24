<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class SystemDashboardController extends Controller
{
    private const PERMISSION_CATEGORIES = [
        [
            'label' => 'Project & Assets',
            'icon' => 'mdi-folder-multiple',
            'color' => 'primary',
            'modules' => [
                'projects', 'equipment', 'equipment-category', 'equipment-assignment',
                'equipment-maintenance', 'equipment-fuel', 'equipment-usage', 'sites',
                'buildings', 'floors', 'amenities', 'floor-plans', 'externalproperty', 'milestones',
            ],
        ],
        [
            'label' => 'HR & Employee',
            'icon' => 'mdi-account-group',
            'color' => 'info',
            'modules' => [
                'employees', 'departments', 'designations', 'employee-assignments',
                'site-workers', 'site-manager-assignments', 'work-schedules', 'attendance',
                'leave', 'employee-documents', 'recruitment', 'training', 'safety-training',
            ],
        ],
        [
            'label' => 'Finance',
            'icon' => 'mdi-cash-multiple',
            'color' => 'success',
            'modules' => [
                'payroll', 'estimate-budget', 'shareholder', 'investmentagreement',
                'investmentinstallment', 'shareholderpayment', 'paymentreceipt', 'refund',
            ],
        ],
        [
            'label' => 'Inventory',
            'icon' => 'mdi-warehouse',
            'color' => 'warning',
            'modules' => [
                'materials', 'category', 'inventory', 'material-issue', 'material-return',
                'stock-transfer', 'consumption', 'stock-adjustment',
            ],
        ],
        [
            'label' => 'Procurement',
            'icon' => 'mdi-cart-outline',
            'color' => 'danger',
            'modules' => ['supplier', 'purchase-request', 'purchase-order', 'grn', 'inspection'],
        ],
        [
            'label' => 'Reports',
            'icon' => 'mdi-chart-box',
            'color' => 'primary',
            'modules' => ['reports', 'material-report'],
        ],
        [
            'label' => 'System & Access',
            'icon' => 'mdi-shield-lock',
            'color' => 'secondary',
            'modules' => ['central', 'dashboard', 'users', 'roles', 'permissions', 'activity-log'],
        ],
    ];

    public function index(): View
    {
        session(['dashboard_context' => 'system']);

        $userCount = User::query()->count();
        $verifiedUsers = User::query()->whereNotNull('email_verified_at')->count();
        $unverifiedUsers = $userCount - $verifiedUsers;
        $usersWithRoles = User::query()->has('roles')->count();
        $usersWithoutRoles = $userCount - $usersWithRoles;
        $emailVerificationRate = $userCount > 0
            ? round(($verifiedUsers / $userCount) * 100, 1)
            : 0;
        $emailUnverifiedRate = $userCount > 0
            ? round(($unverifiedUsers / $userCount) * 100, 1)
            : 0;

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get(['name']);

        $permissionGroups = collect(self::PERMISSION_CATEGORIES)
            ->map(function (array $category) use ($permissions): array {
                $category['count'] = $permissions
                    ->filter(fn (Permission $permission) => collect($category['modules'])
                        ->contains(fn (string $module) => str_starts_with($permission->name, $module.'-')))
                    ->count();

                return $category;
            })
            ->filter(fn (array $category) => $category['count'] > 0)
            ->values();

        $categorizedModules = collect(self::PERMISSION_CATEGORIES)
            ->flatMap(fn (array $category) => $category['modules']);
        $otherPermissionCount = $permissions
            ->reject(fn (Permission $permission) => $categorizedModules
                ->contains(fn (string $module) => str_starts_with($permission->name, $module.'-')))
            ->count();

        if ($otherPermissionCount > 0) {
            $permissionGroups->push([
                'label' => 'Other',
                'icon' => 'mdi-dots-horizontal-circle-outline',
                'color' => 'secondary',
                'count' => $otherPermissionCount,
            ]);
        }

        $roles = Role::query()
            ->where('guard_name', 'web')
            ->withCount('users')
            ->orderByDesc('users_count')
            ->orderBy('name')
            ->get();
        $maxRoleUserCount = (int) $roles->max('users_count');
        $roleDistribution = $roles
            ->take(5)
            ->map(fn (Role $role): array => [
                'name' => $role->name,
                'users' => (int) $role->users_count,
                'percentage' => $maxRoleUserCount > 0
                    ? round(($role->users_count / $maxRoleUserCount) * 100)
                    : 0,
            ])
            ->values();

        $recentUsers = User::query()
            ->with('roles')
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();
        $activityColors = [
            'created' => 'bg-success',
            'updated' => 'bg-primary',
            'deleted' => 'bg-danger',
            'forceDeleted' => 'bg-danger',
            'restored' => 'bg-info',
            'roles_updated' => 'bg-warning',
            'permissions_updated' => 'bg-warning',
        ];
        $activities = ActivityLog::query()
            ->latest('created_at')
            ->limit(4)
            ->get()
            ->map(fn (ActivityLog $activity): array => [
                'title' => Str::headline($activity->event).' '.Str::headline(class_basename($activity->subject_type)),
                'description' => $activity->summary,
                'date' => $activity->created_at?->diffForHumans(),
                'color' => $activityColors[$activity->event] ?? 'bg-secondary',
            ]);

        return view('dashboards.system', [
            'activities' => $activities,
            'emailVerificationRate' => $emailVerificationRate,
            'emailUnverifiedRate' => $emailUnverifiedRate,
            'permissionCount' => $permissions->count(),
            'permissionGroups' => $permissionGroups,
            'recentUsers' => $recentUsers,
            'roleCount' => $roles->count(),
            'roleDistribution' => $roleDistribution,
            'unverifiedUsers' => $unverifiedUsers,
            'usersWithoutRoles' => $usersWithoutRoles,
            'usersWithRoles' => $usersWithRoles,
            'userCount' => $userCount,
            'verifiedUsers' => $verifiedUsers,
            'roleAccessConfigured' => $roles->isNotEmpty() && $permissions->isNotEmpty(),
        ]);
    }
}
