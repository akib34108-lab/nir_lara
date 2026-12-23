<?php

namespace Tests\Feature;

use App\Models\SiteWorker;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteWorkerManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_site_worker_crud_uses_separate_pages_and_a_read_only_list(): void
    {
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $hrManager = User::factory()->create();
        $hrManager->assignRole('HR Manager');
        $this->actingAs($hrManager);

        $this->get(route('site-workers.create'))
            ->assertOk()
            ->assertSee('Create Site Worker');

        $this->post(route('site-workers.store'), [
            'name' => 'Imran Ali',
            'contractor_name' => 'BuildCo',
            'phone' => '01700000000',
            'nid_number' => 'NID-100',
            'joining_date' => '2025-02-01',
            'status' => 'active',
        ])->assertRedirect(route('site-workers.index'));

        $worker = SiteWorker::firstOrFail();
        $this->get(route('site-workers.index'))
            ->assertOk()
            ->assertSee('Imran Ali')
            ->assertSee('View')
            ->assertSee('Edit')
            ->assertSee('Delete')
            ->assertSee('ti-more-alt')
            ->assertDontSee('name="contractor_name"');
        $this->get(route('site-workers.show', $worker))
            ->assertOk()
            ->assertSee('BuildCo');
        $this->get(route('site-workers.edit', $worker))
            ->assertOk()
            ->assertSee('Save Changes');

        $this->put(route('site-workers.update', $worker), [
            'name' => 'Imran Ahmed',
            'contractor_name' => 'BuildCo',
            'phone' => '01700000001',
            'nid_number' => 'NID-100',
            'joining_date' => '2025-02-01',
            'status' => 'inactive',
        ])->assertRedirect(route('site-workers.show', $worker));

        $this->assertDatabaseHas('site_workers', [
            'id' => $worker->id,
            'name' => 'Imran Ahmed',
            'status' => 'inactive',
        ]);

        $this->delete(route('site-workers.destroy', $worker))
            ->assertRedirect(route('site-workers.index'));
        $this->assertDatabaseMissing('site_workers', ['id' => $worker->id]);
    }
}
