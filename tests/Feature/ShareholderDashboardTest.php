<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentAllocation;
use App\Models\Sites;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ShareholderDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_displays_live_portfolio_ownership_and_payment_data(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::create([
            'name' => 'sites-list',
            'guard_name' => 'web',
        ]));
        $shareholder = ShareHolders::create([
            'shareholder_code' => 'SH-DASH-01',
            'name' => 'Dashboard Shareholder',
            'phone' => '0123456789',
            'status' => 1,
        ]);
        $site = Sites::create([
            'project_code' => 'SITE-DASH-01',
            'project_name' => 'Dashboard Project',
            'project_status' => 2,
            'progress' => 35,
            'address' => 'Test Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'estimated_project_budget' => 10000,
        ]);
        $building = $site->buildings()->create([
            'name' => 'Building A',
            'code' => 'BLD-DASH-01',
            'building_type' => 'Residential',
            'structure_type' => 'RCC Frame',
            'status' => 'active',
        ]);
        $floor = $building->floors()->create([
            'name' => 'Floor 1',
            'floor_number' => 1,
            'floor_type' => 'residential',
            'status' => 'active',
        ]);
        $flat = $floor->flats()->create([
            'flat_number' => 'A-101',
            'shareholder_id' => $shareholder->id,
            'status' => 'active',
        ]);
        $agreement = InvestmentAgreement::create([
            'shareholder_id' => $shareholder->id,
            'flat_id' => $flat->id,
            'site_id_snapshot' => $site->id,
            'agreement_no' => 'AG-DASH-01',
            'agreement_date' => '2026-12-01',
            'total_amount' => '1000.00',
            'share_percentage' => '100.00000000',
            'project_budget_snapshot' => '10000.00',
            'allocation_flat_count' => 1,
            'down_payment' => '0.00',
            'payment_duration' => 1,
            'status' => 1,
        ]);
        $installment = InvestmentInstallment::create([
            'investment_agreement_id' => $agreement->id,
            'installment_no' => 1,
            'amount' => '1000.00',
            'due_date' => '2027-01-15',
        ]);
        $payment = ShareholderPayment::create([
            'shareholder_id' => $shareholder->id,
            'investment_agreement_id' => $agreement->id,
            'payment_date' => '2026-12-20',
            'amount' => '400.00',
            'payment_method' => 'cash',
        ]);
        ShareholderPaymentAllocation::create([
            'shareholder_payment_id' => $payment->id,
            'investment_installment_id' => $installment->id,
            'amount' => '400.00',
        ]);

        $this->actingAs($user)
            ->get(route('shareholder'))
            ->assertOk()
            ->assertSee('Shareholder Management Overview')
            ->assertSee('৳ 1,000.00')
            ->assertSee('৳ 400.00')
            ->assertSee('৳ 600.00')
            ->assertSee('40.00%')
            ->assertSee('1 Project')
            ->assertSee('Dashboard Project')
            ->assertSee('35%')
            ->assertSee('Dashboard Shareholder')
            ->assertSee('Due: 15 January 2027')
            ->assertDontSee('id="right-sidebar"', false);
    }
}
