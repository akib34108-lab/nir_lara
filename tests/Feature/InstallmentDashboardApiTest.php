<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\FloorFlat;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentAllocation;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InstallmentDashboardApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_guests_cannot_access_installment_data(): void
    {
        $this->getJson('/api/installments/dashboard')
            ->assertUnauthorized();
    }

    public function test_general_users_receive_a_forbidden_response(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Client');

        Sanctum::actingAs($user);

        $this->getJson('/api/installments/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', "Sorry! You don't have permission to access this page.");
    }

    public function test_shareholders_only_receive_their_own_agreements_and_payments(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Shareholder');
        [$agreement, $shareholder] = $this->createAgreement('AG-OWN-01', '1000.00');
        $shareholder->update(['user_id' => $user->id]);
        $installment = $agreement->installments()->create([
            'installment_no' => 1,
            'amount' => '1000.00',
            'due_date' => today()->addDays(10)->toDateString(),
        ]);
        $payment = ShareholderPayment::create([
            'shareholder_id' => $shareholder->id,
            'investment_agreement_id' => $agreement->id,
            'payment_date' => today()->toDateString(),
            'amount' => '300.00',
            'payment_method' => 'cash',
        ]);
        ShareholderPaymentAllocation::create([
            'shareholder_payment_id' => $payment->id,
            'investment_installment_id' => $installment->id,
            'amount' => '300.00',
        ]);

        [$otherAgreement] = $this->createAgreement('AG-OTHER-01', '9000.00');
        Sanctum::actingAs($user);

        $this->getJson('/api/installments/dashboard?shareholder_id='.$otherAgreement->shareholder_id)
            ->assertOk()
            ->assertJsonPath('data.access_type', 'shareholder')
            ->assertJsonPath('data.summary.total_investment', '1000.00')
            ->assertJsonPath('data.summary.total_paid', '300.00')
            ->assertJsonPath('data.summary.outstanding_due', '700.00')
            ->assertJsonPath('data.installments.0.agreement_no', 'AG-OWN-01')
            ->assertJsonPath('data.installments.0.paid_amount', '300.00')
            ->assertJsonPath('data.installments.0.status', 'Partial')
            ->assertJsonPath('data.payments.0.amount', '300.00')
            ->assertJsonMissing(['agreement_no' => 'AG-OTHER-01']);
    }

    public function test_shareholder_role_without_an_explicit_profile_link_is_denied(): void
    {
        $user = User::factory()->create();
        $user->assignRole('Shareholder');

        Sanctum::actingAs($user);

        $this->getJson('/api/installments/dashboard')
            ->assertForbidden()
            ->assertJsonPath('message', 'No shareholder profile is linked to this account.');
    }

    public function test_employees_and_site_workers_need_the_existing_installment_permission(): void
    {
        $employeeUser = User::factory()->create();
        $employeeUser->assignRole('HR Manager');
        Sanctum::actingAs($employeeUser);

        $this->getJson('/api/installments/dashboard')->assertForbidden();

        $employeeUser->givePermissionTo('investmentinstallment-view');
        $this->getJson('/api/installments/dashboard')
            ->assertOk()
            ->assertJsonPath('data.access_type', 'staff');

        $siteWorkerUser = User::factory()->create();
        $siteWorkerUser->assignRole('Client');
        $siteWorkerUser->siteWorker()->create([
            'worker_code' => 'WORK-API-001',
            'name' => 'Test Worker',
            'phone' => '0123456789',
            'status' => 'active',
        ]);
        Sanctum::actingAs($siteWorkerUser);

        $this->getJson('/api/installments/dashboard')->assertForbidden();

        $siteWorkerUser->givePermissionTo('investmentinstallment-view');
        $this->getJson('/api/installments/dashboard')
            ->assertOk()
            ->assertJsonPath('data.access_type', 'staff');
    }

    private function createAgreement(string $agreementNo, string $totalAmount): array
    {
        $shareholder = ShareHolders::create([
            'shareholder_code' => 'SH-'.$agreementNo,
            'name' => 'Shareholder '.$agreementNo,
            'phone' => '0123456789',
            'status' => 1,
        ]);
        $site = Sites::create([
            'project_code' => 'SITE-'.$agreementNo,
            'project_name' => 'Project '.$agreementNo,
            'project_status' => 1,
            'address' => 'Test Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'estimated_project_budget' => 10000,
        ]);
        $building = Building::create([
            'site_id' => $site->id,
            'name' => 'Building '.$agreementNo,
            'code' => 'BLD-'.$agreementNo,
            'building_type' => 'Residential',
            'structure_type' => 'RCC Frame',
            'status' => 'active',
        ]);
        $floor = Floor::create([
            'building_id' => $building->id,
            'name' => 'Floor 1',
            'floor_number' => 1,
            'floor_type' => 'residential',
            'status' => 'active',
        ]);
        $flat = FloorFlat::create([
            'floor_id' => $floor->id,
            'flat_number' => 'A-101',
            'status' => 'active',
        ]);
        $agreement = InvestmentAgreement::create([
            'shareholder_id' => $shareholder->id,
            'flat_id' => $flat->id,
            'agreement_no' => $agreementNo,
            'agreement_date' => today()->toDateString(),
            'total_amount' => $totalAmount,
            'down_payment' => '0.00',
            'payment_duration' => 12,
            'status' => 1,
        ]);

        return [$agreement, $shareholder];
    }
}
