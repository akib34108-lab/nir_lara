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

class InvestmentAgreementAllocationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
        $this->seed(RolePermissionSeeder::class);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    public function test_create_uses_all_site_flats_excludes_parking_and_ignores_submitted_total(): void
    {
        Carbon::setTestNow('2026-11-30 12:00:00');
        $user = $this->createUser();
        [$site, $flat] = $this->createSiteWithFlats('SITE-ALLOC-01', 85000000, [
            ['building' => 'Building A', 'floor' => 'Floor 2', 'type' => 'residential', 'flat' => 'A-201'],
            ['building' => 'Building A', 'floor' => 'Parking', 'type' => 'parking', 'flat' => 'P-01'],
            ['building' => 'Building B', 'floor' => 'Floor 2', 'type' => 'residential', 'flat' => 'B-201'],
            ['building' => 'Building B', 'floor' => 'Floor 3', 'type' => 'residential', 'flat' => 'B-301'],
        ]);
        $shareholder = $this->createShareholder('SH-ALLOC-01');

        $this->actingAs($user)
            ->get(route('investment-agreements.create'))
            ->assertOk()
            ->assertSee('Green Valley Project')
            ->assertSee('Building A')
            ->assertSee('Floor 2')
            ->assertSee('A-201')
            ->assertDontSee('P-01')
            ->assertSee('share_percentage');

        $this->actingAs($user)
            ->get(route('investment-agreements.allocation', $flat))
            ->assertOk()
            ->assertJsonPath('site', 'Green Valley Project')
            ->assertJsonPath('building', 'Building A')
            ->assertJsonPath('floor', 'Floor 2')
            ->assertJsonPath('flat', 'A-201')
            ->assertJsonPath('project_budget', '85000000.00')
            ->assertJsonPath('total_flats', 3)
            ->assertJsonPath('share_percentage', '33.33333333')
            ->assertJsonPath('contribution_amount', '28333333.33')
            ->assertJsonPath('requires_confirmation', false);

        $this->actingAs($user)
            ->post(route('investment-agreements.store'), [
                'shareholder_id' => $shareholder->id,
                'flat_id' => $flat->id,
                'agreement_no' => 'AG-ALLOC-01',
                'agreement_date' => '2026-12-01',
                'total_amount' => '1.00',
                'share_percentage' => '0.01',
                'down_payment' => '1000.00',
                'payment_duration' => 12,
                'status' => 1,
            ])
            ->assertRedirect(route('investment-agreements.index'));

        $agreement = InvestmentAgreement::where('agreement_no', 'AG-ALLOC-01')->firstOrFail();
        $this->assertSame('28333333.33', $agreement->total_amount);
        $this->assertSame('33.33333333', $agreement->share_percentage);
        $this->assertSame('85000000.00', $agreement->project_budget_snapshot);
        $this->assertSame(3, $agreement->allocation_flat_count);
        $installments = $agreement->installments()->get();
        $this->assertCount(12, $installments);
        $this->assertSame('2026-12-01', $installments[0]->due_date->toDateString());
        $this->assertSame('2027-01-01', $installments[1]->due_date->toDateString());
        $this->assertSame(InvestmentInstallment::STATUS_PENDING, $installments[0]->status);
        $this->assertSame(
            InvestmentInstallment::toCents('28332333.33'),
            array_sum($installments->map(
                fn (InvestmentInstallment $installment) => InvestmentInstallment::toCents(
                    (string) $installment->amount
                )
            )->all())
        );

        $this->actingAs($user)
            ->get(route('investment-agreements.show', $agreement))
            ->assertOk()
            ->assertSee('01 Dec, 2026')
            ->assertSee('Pending');

        $this->actingAs($user)
            ->get(route('investment-agreements.index'))
            ->assertOk()
            ->assertSee(route('investment-agreements.show', $agreement->id))
            ->assertSee(route('investment-agreements.edit', $agreement->id))
            ->assertSee(route('investment-agreements.destroy', $agreement->id));

        $this->assertDatabaseHas('floor_flats', [
            'id' => $flat->id,
            'shareholder_id' => $shareholder->id,
            'ownership_percentage' => '33.33333333',
        ]);
    }

    public function test_missing_schedules_can_be_backfilled_from_existing_agreements(): void
    {
        Carbon::setTestNow('2026-12-19 12:00:00');
        $user = $this->createUser();
        [$site, $flat] = $this->createSiteWithFlats('SITE-BACKFILL-01', 60000, [
            ['building' => 'Building A', 'floor' => 'Floor 1', 'type' => 'residential', 'flat' => 'A-101'],
        ]);
        $shareholder = $this->createShareholder('SH-BACKFILL-01');
        $agreement = InvestmentAgreement::create([
            'shareholder_id' => $shareholder->id,
            'flat_id' => $flat->id,
            'site_id_snapshot' => $site->id,
            'agreement_no' => 'AG-BACKFILL-01',
            'agreement_date' => '2026-12-20',
            'total_amount' => '1200.00',
            'share_percentage' => '100.00000000',
            'project_budget_snapshot' => '60000.00',
            'allocation_flat_count' => 1,
            'down_payment' => '200.00',
            'payment_duration' => 6,
            'status' => 1,
        ]);

        $this->actingAs($user)
            ->artisan('investment-installments:generate-missing', [
                '--agreement' => $agreement->id,
            ])
            ->assertExitCode(0);

        $installments = $agreement->installments()->get();
        $this->assertCount(6, $installments);
        $this->assertSame('2026-12-20', $installments[0]->due_date->toDateString());
        $this->assertSame('2027-01-20', $installments[1]->due_date->toDateString());
        $this->assertSame(InvestmentInstallment::STATUS_PENDING, $installments[0]->status);
        $this->assertSame(
            InvestmentInstallment::toCents('1000.00'),
            array_sum($installments->map(
                fn (InvestmentInstallment $installment) => InvestmentInstallment::toCents(
                    (string) $installment->amount
                )
            )->all())
        );

        $this->artisan('investment-installments:generate-missing', [
            '--agreement' => $agreement->id,
        ])->assertExitCode(0);

        $this->assertSame(6, $agreement->installments()->count());
    }

    public function test_changed_allocation_requires_confirmation_and_preserves_existing_agreement_snapshot(): void
    {
        $user = $this->createUser();
        [$site, $firstFlat, $secondFlat] = $this->createSiteWithFlats('SITE-ALLOC-02', 900000, [
            ['building' => 'Building A', 'floor' => 'Floor 1', 'type' => 'residential', 'flat' => 'A-101'],
            ['building' => 'Building A', 'floor' => 'Floor 2', 'type' => 'residential', 'flat' => 'A-201'],
        ]);
        $firstShareholder = $this->createShareholder('SH-ALLOC-02');
        $secondShareholder = $this->createShareholder('SH-ALLOC-03');

        $this->actingAs($user)
            ->post(route('investment-agreements.store'), $this->agreementData(
                $firstShareholder,
                $firstFlat,
                'AG-ALLOC-02'
            ))
            ->assertRedirect(route('investment-agreements.index'));

        $existingAgreement = InvestmentAgreement::where('agreement_no', 'AG-ALLOC-02')->firstOrFail();
        $thirdFlat = $this->createFlat($site, 'Building B', 'Floor 1', 'residential', 'B-101');

        $this->actingAs($user)
            ->getJson(route('investment-agreements.allocation', $secondFlat))
            ->assertOk()
            ->assertJsonPath('total_flats', 3)
            ->assertJsonPath('requires_confirmation', true);

        $this->actingAs($user)
            ->from(route('investment-agreements.create'))
            ->post(route('investment-agreements.store'), $this->agreementData(
                $secondShareholder,
                $secondFlat,
                'AG-ALLOC-03'
            ))
            ->assertRedirect(route('investment-agreements.create'))
            ->assertSessionHasErrors('allocation_change_confirmed');

        $this->assertDatabaseCount('investment_agreements', 1);
        $this->assertNull($thirdFlat->fresh()->shareholder_id);

        $confirmedData = $this->agreementData($secondShareholder, $secondFlat, 'AG-ALLOC-03');
        $confirmedData['allocation_change_confirmed'] = 1;
        $this->actingAs($user)
            ->post(route('investment-agreements.store'), $confirmedData)
            ->assertRedirect(route('investment-agreements.index'));

        $this->assertDatabaseHas('investment_agreements', [
            'id' => $existingAgreement->id,
            'total_amount' => '450000.00',
            'share_percentage' => '50.00000000',
            'project_budget_snapshot' => '900000.00',
            'allocation_flat_count' => 2,
        ]);
        $this->assertDatabaseHas('investment_agreements', [
            'agreement_no' => 'AG-ALLOC-03',
            'total_amount' => '300000.00',
            'share_percentage' => '33.33333333',
            'project_budget_snapshot' => '900000.00',
            'allocation_flat_count' => 3,
        ]);

        $this->actingAs($user)
            ->getJson(route('investment-agreements.allocation', $thirdFlat))
            ->assertOk()
            ->assertJsonPath('requires_confirmation', false);
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
    }

    private function createShareholder(string $code): ShareHolders
    {
        return ShareHolders::create([
            'shareholder_code' => $code,
            'name' => 'Shareholder '.$code,
            'phone' => '0123456789',
            'status' => 1,
        ]);
    }

    private function createSiteWithFlats(string $code, float $budget, array $flatDefinitions): array
    {
        $site = Sites::create([
            'project_code' => $code,
            'project_name' => 'Green Valley Project',
            'project_status' => 1,
            'address' => 'Test Road',
            'city' => 'Dhaka',
            'district' => 'Dhaka',
            'country' => 'Bangladesh',
            'land_area' => 10,
            'land_area_unit' => 1,
            'estimated_project_budget' => $budget,
        ]);

        $flats = [];
        foreach ($flatDefinitions as $definition) {
            $flats[] = $this->createFlat(
                $site,
                $definition['building'],
                $definition['floor'],
                $definition['type'],
                $definition['flat']
            );
        }

        return [$site, ...$flats];
    }

    private function createFlat(Sites $site, string $buildingName, string $floorName, string $floorType, string $flatNumber): FloorFlat
    {
        $building = Building::firstOrCreate(
            ['site_id' => $site->id, 'name' => $buildingName],
            [
                'code' => 'BLD-'.str_replace(' ', '-', strtoupper($site->project_code.'-'.$buildingName)),
                'building_type' => 'Residential',
                'structure_type' => 'RCC Frame',
                'status' => 'active',
            ]
        );
        $floorNumber = Floor::where('building_id', $building->id)->count() + 1;
        $floor = $building->floors()->create([
            'name' => $floorName,
            'floor_number' => $floorNumber,
            'floor_type' => $floorType,
            'status' => 'active',
        ]);

        return $floor->flats()->create([
            'flat_number' => $flatNumber,
            'status' => 'active',
        ]);
    }

    private function agreementData(ShareHolders $shareholder, FloorFlat $flat, string $agreementNo): array
    {
        return [
            'shareholder_id' => $shareholder->id,
            'flat_id' => $flat->id,
            'agreement_no' => $agreementNo,
            'agreement_date' => '2026-12-01',
            'total_amount' => '1.00',
            'down_payment' => '0.00',
            'payment_duration' => 12,
            'status' => 1,
        ];
    }
}
