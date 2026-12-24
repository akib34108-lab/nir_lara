<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ManagementAuthorizationAuditFixTest extends TestCase
{
    use RefreshDatabase;

    public function test_management_dashboards_and_permission_catalog_require_explicit_permissions(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();

        foreach (['/cms', '/shms', '/system', '/permissions'] as $path) {
            $this->actingAs($user)->get($path)->assertForbidden();
        }

        $this->actingAs($user)->get('/permissions/1')->assertMethodNotAllowed();
    }

    public function test_permissions_can_be_created_with_list_actions_and_hyphenated_module_names(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->givePermissionTo([
            'permissions-list',
            'permissions-create',
            'permissions-edit',
        ]);

        $this->actingAs($user)
            ->post(route('permissions.store'), [
                'module' => 'asset-audit',
                'action' => 'list',
            ])
            ->assertRedirect(route('permissions.index'));

        $permission = Permission::findByName('asset-audit-list', 'web');
        $this->assertSame('asset-audit-list', $permission->name);

        $this->actingAs($user)
            ->get(route('permissions.index'))
            ->assertOk()
            ->assertSee('data-module="asset-audit"', false)
            ->assertSee('data-action="list"', false);

        $this->actingAs($user)
            ->put(route('permissions.update', $permission), [
                'module' => 'construction-audit',
                'action' => 'view',
            ])
            ->assertRedirect(route('permissions.index'));

        $this->assertSame(
            'construction-audit-view',
            $permission->fresh()->name
        );
    }
}
