<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_central_report_categories_and_module_links_render(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        foreach (['project', 'hr', 'inventory', 'financial'] as $category) {
            $response = $this->actingAs($user)
                ->get(route('reports.index', ['category' => $category]));
            if ($category === 'inventory') {
                $response->assertRedirect(route('material-reports.index'));
            } else {
                $response->assertOk();
            }
        }

        $this->actingAs($user)
            ->get(route('reports.index'))
            ->assertSee('Reports');
    }

    public function test_reports_pages_keep_only_the_central_report_sidebar_item_active(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');
        $menuIds = [
            'projects-menu',
            'human-resource-menu',
            'payroll-menu',
            'payment-management-menu',
            'material-menu',
            'inventory-menu',
            'equipment-management-menu',
        ];
        $urls = [
            route('reports.index'),
            route('reports.index', ['category' => 'project']),
            route('reports.index', ['category' => 'hr']),
            route('reports.index', ['category' => 'financial']),
        ];

        foreach ($urls as $url) {
            $html = $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->getContent();

            foreach ($menuIds as $menuId) {
                preg_match('/<div class="collapse(?: ([^"]+))?" id="'.$menuId.'"/', $html, $matches);
                $isOpen = isset($matches[1]) && str_contains($matches[1], 'show');
                $this->assertFalse($isOpen, "Unexpected expanded sidebar group {$menuId} on a reports page.");
            }
            $this->assertSame(3, substr_count($html, 'data-no-auto-active="true"'));
            $this->assertMatchesRegularExpression('/<a class="nav-link active"[^>]*>\s*<i class="ti-bar-chart menu-icon"><\/i>/', $html);
        }
    }

    public function test_reports_navigation_is_visible_only_in_construction_management_dashboards(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        foreach ([
            'admin' => true,
            'project_manager' => true,
            'human_resource' => false,
            'shareholder' => false,
            'system' => false,
        ] as $context => $shouldBeVisible) {
            $html = $this->actingAs($user)
                ->withSession(['dashboard_context' => $context])
                ->get(route('reports.index'))
                ->assertOk()
                ->getContent();

            $sidebarStart = strpos($html, '<nav class="sidebar sidebar-offcanvas" id="sidebar">');
            $this->assertNotFalse($sidebarStart);
            $sidebarEnd = strpos($html, '</nav>', $sidebarStart);
            $this->assertNotFalse($sidebarEnd);
            $sidebar = substr($html, $sidebarStart, $sidebarEnd - $sidebarStart);

            $this->assertSame(
                $shouldBeVisible,
                str_contains($sidebar, 'Reports &amp; Analytics'),
                "Unexpected reports navigation visibility for {$context} dashboard."
            );

            if (! $shouldBeVisible) {
                $this->assertStringNotContainsString('Project Reports', $sidebar);
                $this->assertStringNotContainsString('HR Reports', $sidebar);
                $this->assertStringNotContainsString('Financial Reports', $sidebar);
            }
        }
    }

    public function test_report_filters_exports_and_print_render(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $query = [
            'category' => 'project',
            'type' => 'project-summary',
            'date_from' => '2026-01-01',
            'date_to' => '2026-12-31',
        ];

        $this->actingAs($user)
            ->get(route('reports.index', $query))
            ->assertOk()
            ->assertSee('Project Summary');

        $this->actingAs($user)
            ->get(route('reports.export', array_merge($query, ['format' => 'csv'])))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');

        $this->actingAs($user)
            ->get(route('reports.export', array_merge($query, ['format' => 'xlsx'])))
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.ms-excel');

        $this->actingAs($user)
            ->get(route('reports.print', $query))
            ->assertOk()
            ->assertSee('Print Report');

        $this->actingAs($user)
            ->get(route('reports.pdf', $query))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_existing_inventory_report_export_print_and_pdf_use_the_existing_controller(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        $query = ['type' => 'current-stock'];

        $this->actingAs($user)
            ->get(route('material-reports.export', array_merge($query, ['format' => 'csv'])))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('material-reports.print', $query))
            ->assertOk()
            ->assertSee('Material Report');

        $this->actingAs($user)
            ->get(route('material-reports.pdf', $query))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }
}
