<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_live_users_roles_and_permission_groups(): void
    {
        $verifiedUser = User::factory()->create([
            'name' => 'Verified Admin',
            'email_verified_at' => now(),
        ]);
        $this->actingAs($verifiedUser);

        $unverifiedUser = User::factory()->create([
            'name' => 'Unverified User',
            'email_verified_at' => null,
        ]);
        $role = Role::create([
            'name' => 'Operations',
            'guard_name' => 'web',
        ]);
        $permission = Permission::create([
            'name' => 'projects-list',
            'guard_name' => 'web',
        ]);
        $systemPermission = Permission::create([
            'name' => 'users-list',
            'guard_name' => 'web',
        ]);
        $role->givePermissionTo($permission);
        $verifiedUser->assignRole($role);
        $verifiedUser->givePermissionTo($systemPermission);

        $this->get(route('system'))
            ->assertOk()
            ->assertSee('Registered accounts')
            ->assertSee('Verified Admin')
            ->assertSee('Unverified User')
            ->assertSee('Operations')
            ->assertSee('Project &amp; Assets', false)
            ->assertSee('No role assigned')
            ->assertSee('Role-Based Access Configured')
            ->assertSee('Created User #')
            ->assertSee('Created Permission #')
            ->assertDontSee('id="right-sidebar"', false);
    }

    public function test_dashboard_handles_unconfigured_roles_and_permissions(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::create([
            'name' => 'users-list',
            'guard_name' => 'web',
        ]));

        $this->actingAs($user)
            ->get(route('system'))
            ->assertOk()
            ->assertSee('No roles have been configured yet.')
            ->assertSee('users-list');
    }
}
