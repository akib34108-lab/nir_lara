<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use App\Services\ActivityLogger;
use Spatie\Permission\Models\Role;

class UserListController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = User::with('roles')->latest()->paginate(10);
        $roles = Role::orderBy('name')->get();
        return view('user_access.users.index', compact('users', 'roles'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function assignRole(Request $request, User $user, ActivityLogger $activityLogger)
    {
        $request->validate([
            'role' => 'required|exists:roles,name',
        ]);

        $previousRoles = $user->getRoleNames()->sort()->values()->all();
        $user->syncRoles($request->role);
        $currentRoles = $user->getRoleNames()->sort()->values()->all();

        if ($previousRoles !== $currentRoles) {
            $activityLogger->recordCustom(
                $user,
                'roles_updated',
                'Roles for '.$user->name.' changed from ['.implode(', ', $previousRoles).'] to ['.implode(', ', $currentRoles).'].',
                ['roles']
            );
        }

        return redirect()->route('users-list.index')
            ->with('success', 'Role assigned successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        //
    }
}
