<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\FloorFlat;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareHolders;
use App\Models\Sites;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class InvestmentInstallmentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
        $this->seed(RolePermissionSeeder::class);
        Carbon::setTestNow('2026-12-20 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_it_creates_multiple_installments_and_shows_the_agreement_summary(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-INST-01', '1000000.00');

        $this->actingAs($user)
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '400000.00', 'due_date' => '2027-01-01'],
                    ['installment_no' => 2, 'amount' => '500000.00', 'due_date' => '2027-02-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.index'));

        $this->assertDatabaseCount('investment_installments', 2);
        $this->assertSame(2, $agreement->installments()->count());

        $this->actingAs($user)
            ->get(route('investment-installments.create', [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
            ]))
            ->assertOk()
            ->assertSee('Remaining to Schedule');

        $this->actingAs($user)
            ->get(route('investment-installments.index', [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'status' => InvestmentInstallment::STATUS_PENDING,
                'due_from' => '2027-01-01',
                'due_to' => '2027-01-15',
                'search' => 'AG-INST-01',
            ]))
            ->assertOk()
            ->assertSee('AG-INST-01')
            ->assertSee('#1')
            ->assertDontSee('#2');

        $installment = $agreement->installments()->firstOrFail();
        $this->actingAs($user)
            ->get(route('investment-installments.edit', $installment))
            ->assertOk()
            ->assertSee('Edit Investment Installment');

        $this->actingAs($user)
            ->get(route('investment-installments.show', $installment))
            ->assertOk()
            ->assertSee('Agreement Schedule');

        $this->actingAs($user)
            ->get(route('investment-agreements.show', $agreement))
            ->assertOk()
            ->assertSee('Total Scheduled Amount')
            ->assertSee('900,000.00')
            ->assertSee('Total Outstanding');
    }

    public function test_an_unallocated_installment_can_be_edited_and_soft_deleted(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-INST-04', '2000.00');
        $installment = $agreement->installments()->create([
            'installment_no' => 1,
            'amount' => '1000.00',
            'due_date' => '2027-01-01',
        ]);

        $this->actingAs($user)
            ->put(route('investment-installments.update', $installment), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installment_no' => 2,
                'amount' => '1500.00',
                'due_date' => '2027-02-01',
                'note' => 'Updated schedule',
            ])
            ->assertRedirect(route('investment-installments.show', $installment));

        $this->assertDatabaseHas('investment_installments', [
            'id' => $installment->id,
            'installment_no' => 2,
            'amount' => '1500.00',
        ]);

        $this->actingAs($user)
            ->delete(route('investment-installments.destroy', $installment))
            ->assertRedirect(route('investment-installments.index'));

        $this->assertSoftDeleted('investment_installments', ['id' => $installment->id]);
    }

    public function test_it_rejects_schedules_above_the_agreement_total_or_out_of_date_order(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-INST-02', '1000.00');

        $this->actingAs($user)
            ->from(route('investment-installments.create'))
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '600.00', 'due_date' => '2027-02-01'],
                    ['installment_no' => 2, 'amount' => '500.00', 'due_date' => '2027-03-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.create'))
            ->assertSessionHasErrors('installments');

        $this->actingAs($user)
            ->from(route('investment-installments.create'))
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '500.00', 'due_date' => '2027-02-01'],
                    ['installment_no' => 2, 'amount' => '500.00', 'due_date' => '2027-01-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.create'))
            ->assertSessionHasErrors('installments');

        $this->assertDatabaseCount('investment_installments', 0);
    }

    public function test_installments_cannot_be_created_for_a_non_active_agreement(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-INST-05', '1000.00');
        $agreement->update(['status' => 2]);

        $this->actingAs($user)
            ->from(route('investment-installments.create'))
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '1000.00', 'due_date' => '2027-01-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.create'))
            ->assertSessionHasErrors('investment_agreement_id');

        $this->assertDatabaseCount('investment_installments', 0);
    }

    public function test_down_payment_reduces_the_amount_available_for_installments_and_outstanding_balance(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement(
            'AG-INST-DOWN-PAYMENT',
            '12500000.00',
            '500000.00'
        );

        $this->actingAs($user)
            ->get(route('investment-installments.create', [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
            ]))
            ->assertOk()
            ->assertSee('Down Payment:')
            ->assertSee('data-down-payment="500000.00"', false);

        $this->actingAs($user)
            ->from(route('investment-installments.create'))
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '12000000.01', 'due_date' => '2027-01-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.create'))
            ->assertSessionHasErrors('installments');

        $this->assertDatabaseCount('investment_installments', 0);

        $this->actingAs($user)
            ->post(route('investment-installments.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installments' => [
                    ['installment_no' => 1, 'amount' => '12000000.00', 'due_date' => '2027-01-01'],
                ],
            ])
            ->assertRedirect(route('investment-installments.index'));

        $summary = $agreement->fresh()->installmentSummary();
        $this->assertSame('12500000.00', $summary['total_investment']);
        $this->assertSame('500000.00', $summary['down_payment']);
        $this->assertSame('12000000.00', $summary['total_scheduled']);
        $this->assertSame('0.00', $summary['total_paid']);
        $this->assertSame('12000000.00', $summary['total_outstanding']);

        $this->actingAs($user)
            ->get(route('investment-installments.index', [
                'investment_agreement_id' => $agreement->id,
            ]))
            ->assertOk()
            ->assertSee('01 Jan, 2027')
            ->assertSee('12,000,000.00 BDT')
            ->assertSee(InvestmentInstallment::STATUS_PENDING);

        $this->actingAs($user)
            ->get(route('investment-agreements.show', $agreement))
            ->assertOk()
            ->assertSee('500,000.00 BDT')
            ->assertSee('12,000,000.00 BDT');
    }

    public function test_status_accessors_scopes_and_payment_edit_delete_rules_use_allocation_amounts(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-INST-03', '10000.00');

        $overdue = $agreement->installments()->create([
            'installment_no' => 1,
            'amount' => '1000.00',
            'due_date' => '2026-12-19',
        ]);
        $pending = $agreement->installments()->create([
            'installment_no' => 2,
            'amount' => '1000.00',
            'due_date' => '2026-12-20',
        ]);

        $this->assertSame(InvestmentInstallment::STATUS_OVERDUE, $overdue->status);
        $this->assertSame(InvestmentInstallment::STATUS_PENDING, $pending->status);
        $this->assertSame('0.00', $pending->paid_amount);

        $pendingPayment = $agreement->payments()->create([
            'shareholder_id' => $shareholder->id,
            'payment_date' => '2026-12-20',
            'amount' => '400.00',
            'payment_method' => 'cash',
        ]);
        $pendingPayment->allocations()->create([
            'investment_installment_id' => $pending->id,
            'amount' => '400.00',
        ]);

        $overduePayment = $agreement->payments()->create([
            'shareholder_id' => $shareholder->id,
            'payment_date' => '2026-12-20',
            'amount' => '1000.00',
            'payment_method' => 'cash',
        ]);
        $overduePayment->allocations()->create([
            'investment_installment_id' => $overdue->id,
            'amount' => '1000.00',
        ]);

        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $pending->fresh()->status);
        $this->assertSame(InvestmentInstallment::STATUS_PAID, $overdue->fresh()->status);
        $this->assertSame(
            '400.00',
            InvestmentInstallment::withPaidAmount()->findOrFail($pending->id)->paid_amount
        );
        $this->assertSame('1400.00', $agreement->fresh()->installmentSummary()['total_paid']);
        $this->assertSame(1, InvestmentInstallment::withStatus(InvestmentInstallment::STATUS_PARTIAL_PAID)->count());
        $this->assertSame(1, InvestmentInstallment::withStatus(InvestmentInstallment::STATUS_PAID)->count());

        $this->actingAs($user)
            ->put(route('investment-installments.update', $pending), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'installment_no' => 2,
                'amount' => '399.99',
                'due_date' => '2026-12-20',
            ])
            ->assertSessionHasErrors('amount');

        $this->actingAs($user)
            ->delete(route('investment-installments.destroy', $pending))
            ->assertSessionHasErrors('installment');

        $this->assertDatabaseHas('investment_installments', ['id' => $pending->id]);
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    private function createAgreement(
        string $agreementNo,
        string $totalAmount,
        string $downPayment = '0.00'
    ): array {
        $shareholder = ShareHolders::create([
            'shareholder_code' => 'SH-'.$agreementNo,
            'name' => 'Shareholder '.$agreementNo,
            'phone' => '0123456789',
            'status' => 1,
        ]);

        $site = Sites::create([
            'project_code' => 'SITE-'.$agreementNo,
            'project_name' => 'Installment Test Project',
            'project_status' => 1,
            'address' => 'Test Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'estimated_project_budget' => 1000000,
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
            'agreement_date' => '2026-12-01',
            'total_amount' => $totalAmount,
            'down_payment' => $downPayment,
            'payment_duration' => 12,
            'status' => 1,
        ]);

        return [$agreement, $shareholder];
    }
}
