<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Database\Seeders\RolePermissionSeeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SystemActivityLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_admin_roles_receive_activity_log_access(): void
    {
        $this->seed(RolePermissionSeeder::class);

        $this->assertTrue(Role::findByName('Super Admin')->hasPermissionTo('activity-log-list'));
        $this->assertTrue(Role::findByName('Company Admin')->hasPermissionTo('activity-log-list'));
    }

    public function test_only_users_with_activity_log_permission_can_view_the_log(): void
    {
        $permission = Permission::create([
            'name' => 'activity-log-list',
            'guard_name' => 'web',
        ]);
        $projectPermission = Permission::create([
            'name' => 'projects-list',
            'guard_name' => 'web',
        ]);
        $adminRole = Role::create([
            'name' => 'System Admin',
            'guard_name' => 'web',
        ]);
        $adminRole->givePermissionTo($permission);
        $adminRole->givePermissionTo($projectPermission);
        $admin = User::factory()->create();
        $admin->assignRole($adminRole);

        ActivityLog::query()->create([
            'event' => 'updated',
            'subject_type' => User::class,
            'subject_id' => '42',
            'summary' => 'Updated User #42 (name)',
            'changed_fields' => ['name'],
            'created_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('system.activity-logs.index'))
            ->assertOk()
            ->assertSee('Activity Logs')
            ->assertSee('ti-clipboard menu-icon', false)
            ->assertSee('Updated User #42 (name)');

        $this->get(route('projects'))
            ->assertOk()
            ->assertDontSee('Activity Logs');

        $this->actingAs(User::factory()->create())
            ->get(route('system.activity-logs.index'))
            ->assertForbidden();
    }

    public function test_model_changes_are_logged_without_storing_sensitive_values_or_field_names(): void
    {
        $actor = User::factory()->create();
        $subject = User::factory()->create();

        $this->actingAs($actor);

        $subject->name = 'Updated Name';
        $subject->password = 'new-secret-password';
        $subject->save();

        $activity = ActivityLog::query()
            ->where('subject_type', User::class)
            ->where('subject_id', (string) $subject->id)
            ->where('event', 'updated')
            ->latest('created_at')
            ->firstOrFail();

        $this->assertSame($actor->id, $activity->causer_id);
        $this->assertSame(['name'], $activity->changed_fields);
        $this->assertStringNotContainsString('new-secret-password', $activity->summary);
    }
}
