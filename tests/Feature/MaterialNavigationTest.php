<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MaterialNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_material_and_inventory_features_are_grouped_in_separate_sidebar_modules(): void
    {
        $this->seed(RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        Route::get('/test-material-navigation', fn () => view('layouts.partials.sidebar'))
            ->middleware('auth')
            ->name('test.material-navigation');

        $response = $this->actingAs($user)
            ->withSession(['dashboard_context' => 'project_manager'])
            ->get('/test-material-navigation')
            ->assertOk();

        $document = new DOMDocument();
        $previousLibxmlErrorSetting = libxml_use_internal_errors(true);
        $document->loadHTML($response->getContent());
        libxml_clear_errors();
        libxml_use_internal_errors($previousLibxmlErrorSetting);
        $xpath = new DOMXPath($document);

        $labelsForMenu = static function (string $menuId) use ($xpath): array {
            $links = $xpath->query('//*[@id="'.$menuId.'"]//a');
            $labels = [];
            foreach ($links as $link) {
                $labels[] = trim(preg_replace('/\s+/', ' ', $link->textContent));
            }

            return $labels;
        };

        $this->assertSame([
            'Material List',
            'Material Receiving',
            'Material Inspection',
            'Material Issue',
            'Material Returns',
            'Material Reports',
        ], $labelsForMenu('material-menu'));
        $this->assertSame([
            'Material Inventory',
            'Purchase Requests',
            'Purchase Orders',
            'Stock Transfer',
            'Consumption',
            'Stock Adjustment',
        ], $labelsForMenu('inventory-menu'));
    }

}
