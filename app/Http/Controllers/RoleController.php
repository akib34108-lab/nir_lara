<?php

namespace App\Http\Controllers;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('permissions')->paginate(10);
        return view('user_access.roles.index', compact('roles'));
    }

    public function create()
    {
        $permissions = Permission::all();
        return view('user_access.roles.create', compact('permissions'));
    }

    public function store(Request $request, ActivityLogger $activityLogger)
    {
        $request->validate([
            'name' => 'required|unique:roles,name',
            'permissions' => 'sometimes|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role = Role::create(['name' => $request->input('name'), 'guard_name' => 'web']);
        $permissions = $request->input('permissions', []);
        $role->syncPermissions($permissions);

        if ($permissions !== []) {
            $activityLogger->recordCustom(
                $role,
                'permissions_updated',
                'Permissions were assigned to the '.$role->name.' role.',
                ['permissions']
            );
        }

        return redirect()->route('roles.index')
            ->with('success', 'Role created successfully.');
    }

    public function show(Role $role)
    {
        $role->load('permissions');
        return view('user_access.roles.show', compact('role'));
    }

    public function edit(Role $role)
    {
        $permissions = Permission::all();
        $rolePermissions = $role->permissions->pluck('name')->toArray();
        return view('user_access.roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role, ActivityLogger $activityLogger)
    {
        $request->validate([
            'name' => 'required|unique:roles,name,' . $role->id,
            'permissions' => 'sometimes|array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $role->update(['name' => $request->input('name')]);

        $previousPermissions = $role->permissions()->pluck('name')->sort()->values()->all();
        $permissions = $request->input('permissions', []);
        $role->syncPermissions($permissions);
        $currentPermissions = $role->permissions()->pluck('name')->sort()->values()->all();

        if ($previousPermissions !== $currentPermissions) {
            $activityLogger->recordCustom(
                $role,
                'permissions_updated',
                'Permissions for the '.$role->name.' role were updated.',
                ['permissions']
            );
        }

        return redirect()->route('roles.index')
            ->with('success', 'Role updated successfully.');
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'Super Admin') {
            return redirect()->route('roles.index')
                ->with('error', 'Super Admin role cannot be deleted.');
        }

        $role->delete();

        return redirect()->route('roles.index')
            ->with('success', 'Role deleted successfully.');
    }
}