<?php

namespace Tests\Feature;

use App\Models\BudgetCategory;
use App\Models\EstimateBudget;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class EstimateBudgetManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_estimate_budget_crud_uses_site_budget_and_calculates_allocations(): void
    {
        $user = $this->createUserWithRole('Super Admin');
        $site = $this->createSite('SITE-BUDGET-01', 10000000);
        $foundation = BudgetCategory::where('name', 'Foundation Work')->firstOrFail();
        $electrical = BudgetCategory::where('name', 'Electrical Work')->firstOrFail();

        $this->actingAs($user)
            ->get(route('estimate-budgets.create'))
            ->assertOk()
            ->assertSee('SITE-BUDGET-01 - Test Site SITE-BUDGET-01')
            ->assertSee('data-budget="10000000"', false)
            ->assertSee('Remaining Budget %')
            ->assertSee('Land Purchase')
            ->assertSee('Add Category');

        $this->actingAs($user)
            ->post(route('estimate-budgets.store'), [
                'site_id' => $site->id,
                'items' => [
                    ['category_id' => $foundation->id, 'estimated_amount' => '1000000.00'],
                    ['category_id' => $electrical->id, 'estimated_amount' => '500000.00'],
                ],
            ])
            ->assertRedirect(route('estimate-budgets.index'));

        $estimateBudget = EstimateBudget::with('items')->firstOrFail();
        $this->assertSame(150000000, (int) round($estimateBudget->totalAllocatedAmount() * 100));
        $this->assertSame(15.0, $estimateBudget->totalAllocationPercentage());
        $this->assertSame(8500000.0, $estimateBudget->remainingAmount());
        $this->assertDatabaseHas('estimate_budget_items', [
            'estimate_budget_id' => $estimateBudget->id,
            'category_id' => $foundation->id,
            'estimated_amount' => '1000000.00',
        ]);

        $this->actingAs($user)
            ->get(route('estimate-budgets.show', $estimateBudget))
            ->assertOk()
            ->assertSee('10.00%')
            ->assertSee('15.00%')
            ->assertSee('85.00%');

        $this->actingAs($user)
            ->put(route('estimate-budgets.update', $estimateBudget), [
                'site_id' => $site->id,
                'items' => [
                    ['category_id' => $foundation->id, 'estimated_amount' => '2000000.00'],
                ],
            ])
            ->assertRedirect(route('estimate-budgets.show', $estimateBudget));

        $this->assertDatabaseCount('estimate_budget_items', 1);
        $this->actingAs($user)
            ->delete(route('estimate-budgets.destroy', $estimateBudget))
            ->assertRedirect(route('estimate-budgets.index'));
        $this->assertSoftDeleted('estimate_budgets', ['id' => $estimateBudget->id]);
    }

    public function test_allocations_cannot_exceed_site_budget_or_be_negative(): void
    {
        $user = $this->createUserWithRole('Super Admin');
        $site = $this->createSite('SITE-BUDGET-02', 100000);
        $category = BudgetCategory::where('name', 'Foundation Work')->firstOrFail();

        $this->actingAs($user)
            ->from(route('estimate-budgets.create'))
            ->post(route('estimate-budgets.store'), [
                'site_id' => $site->id,
                'items' => [
                    ['category_id' => $category->id, 'estimated_amount' => '100000.01'],
                ],
            ])
            ->assertRedirect(route('estimate-budgets.create'))
            ->assertSessionHasErrors('items');
        $this->assertDatabaseCount('estimate_budgets', 0);

        $this->actingAs($user)
            ->from(route('estimate-budgets.create'))
            ->post(route('estimate-budgets.store'), [
                'site_id' => $site->id,
                'items' => [
                    ['category_id' => $category->id, 'estimated_amount' => '-1.00'],
                ],
            ])
            ->assertSessionHasErrors('items.0.estimated_amount');
    }

    public function test_custom_categories_are_added_inline_and_duplicates_are_rejected(): void
    {
        $user = $this->createUserWithRole('Super Admin');
        $this->actingAs($user)
            ->postJson(route('estimate-budgets.categories.store'), ['name' => '  Site Preparation  '])
            ->assertCreated()
            ->assertJsonPath('name', 'Site Preparation');

        $this->assertDatabaseHas('budget_categories', [
            'name' => 'Site Preparation',
            'is_predefined' => false,
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)
            ->postJson(route('estimate-budgets.categories.store'), ['name' => 'site preparation'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('name');

        $shareholder = $this->createUserWithRole('Shareholder');
        $this->actingAs($shareholder)
            ->postJson(route('estimate-budgets.categories.store'), ['name' => 'Restricted Category'])
            ->assertForbidden();
    }

    private function createUserWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createSite(string $code, float $budget): Sites
    {
        return Sites::create([
            'project_code' => $code,
            'project_name' => 'Test Site '.$code,
            'project_status' => 1,
            'address' => 'Test address',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'estimated_project_budget' => $budget,
        ]);
    }
}
