<?php

namespace Tests\Feature;

use App\Models\Building;
use App\Models\Floor;
use App\Models\FloorFlat;
use App\Models\InvestmentAgreement;
use App\Models\InvestmentInstallment;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentReceipt;
use App\Models\ShareholderRefund;
use App\Models\ShareHolders;
use App\Models\Sites;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShareholderPaymentManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/test-dashboard', fn () => response()->noContent())->name('dashboard');
        $this->seed(RolePermissionSeeder::class);
    }

    public function test_it_allocates_payments_to_multiple_installments_and_supports_multiple_payments_per_installment(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-PAY-01', '2000.00');
        $firstInstallment = $this->createInstallment($agreement, 1, '500.00');
        $secondInstallment = $this->createInstallment($agreement, 2, '500.00');
        $thirdInstallment = $this->createInstallment($agreement, 3, '1000.00');

        $firstPaymentData = $this->paymentData(
            $shareholder,
            $agreement,
            [$firstInstallment->id => '300.00']
        );
        $firstPaymentData['amount'] = '999.00';

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $firstPaymentData)
            ->assertRedirect();

        $this->assertSame('300.00', ShareholderPayment::query()->firstOrFail()->amount);
        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $firstInstallment->fresh()->status);

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [$firstInstallment->id => '200.00']
            ))
            ->assertRedirect();

        $this->assertSame(InvestmentInstallment::STATUS_PAID, $firstInstallment->fresh()->status);

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [
                    $secondInstallment->id => '200.00',
                    $thirdInstallment->id => '500.00',
                ]
            ))
            ->assertRedirect();

        $thirdPayment = ShareholderPayment::query()->latest('id')->firstOrFail();
        $this->assertSame('700.00', $thirdPayment->allocated_amount);
        $this->assertSame('0.00', $thirdPayment->unallocated_amount);
        $this->assertSame(2, $thirdPayment->allocations()->count());
        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $secondInstallment->fresh()->status);
        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $thirdInstallment->fresh()->status);

        $this->actingAs($user)
            ->get(route('shareholder-payments.index', ['search' => $thirdPayment->payment_reference]))
            ->assertOk()
            ->assertSee($thirdPayment->payment_reference)
            ->assertSee('Total Payments Received');

        $this->actingAs($user)
            ->get(route('shareholder-payments.show', $thirdPayment))
            ->assertOk()
            ->assertSee('Installment Allocations')
            ->assertSee('700.00 BDT');
    }

    public function test_shareholder_profile_lists_installments_and_their_payment_statuses(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-PROFILE-INST', '300.00');
        $paidInstallment = $this->createInstallment($agreement, 1, '100.00');
        $overdueInstallment = $this->createInstallment($agreement, 2, '100.00');
        $pendingInstallment = $this->createInstallment($agreement, 3, '100.00');
        $overdueInstallment->update(['due_date' => today()->subDay()]);

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [$paidInstallment->id => '100.00']
            ))
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('share-holders.show', $shareholder))
            ->assertOk()
            ->assertSee('href="#installment-information"', false)
            ->assertSee('AG-PROFILE-INST')
            ->assertSee('#1')
            ->assertSee('#2')
            ->assertSee('#3')
            ->assertSee(InvestmentInstallment::STATUS_PAID)
            ->assertSee(InvestmentInstallment::STATUS_OVERDUE)
            ->assertSee(InvestmentInstallment::STATUS_PENDING);
    }

    public function test_it_rejects_cross_agreement_and_over_balance_allocations(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-PAY-02', '1000.00');
        [$otherAgreement] = $this->createAgreement('AG-PAY-03', '1000.00');
        $installment = $this->createInstallment($agreement, 1, '500.00');
        $otherInstallment = $this->createInstallment($otherAgreement, 1, '500.00');

        $this->actingAs($user)
            ->from(route('shareholder-payments.create'))
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [
                    $installment->id => '300.00',
                    $otherInstallment->id => '201.00',
                ]
            ))
            ->assertRedirect(route('shareholder-payments.create'))
            ->assertSessionHasErrors('allocations');

        $this->assertDatabaseCount('shareholder_payments', 0);
        $this->assertDatabaseCount('shareholder_payment_allocations', 0);

        $this->actingAs($user)
            ->from(route('shareholder-payments.create'))
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [$installment->id => '500.00']
            ))
            ->assertRedirect();

        $this->actingAs($user)
            ->from(route('shareholder-payments.create'))
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [$installment->id => '0.01']
            ))
            ->assertRedirect(route('shareholder-payments.create'))
            ->assertSessionHasErrors("allocations.{$installment->id}");

        $this->assertDatabaseCount('shareholder_payments', 1);
        $this->assertSame(InvestmentInstallment::STATUS_PAID, $installment->fresh()->status);
    }

    public function test_it_edits_and_soft_deletes_payments_and_receipts(): void
    {
        Storage::fake('public');
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-PAY-04', '1000.00');
        $installment = $this->createInstallment($agreement, 1, '500.00');
        $data = $this->paymentData($shareholder, $agreement, [
            $installment->id => '150.00',
        ]);
        $data['receipt'] = UploadedFile::fake()->create('payment-receipt.pdf', 20, 'application/pdf');

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $data)
            ->assertRedirect();

        $payment = ShareholderPayment::query()->firstOrFail();
        Storage::disk('public')->assertExists($payment->receipt_path);

        $this->actingAs($user)
            ->get(route('shareholder-payments.edit', $payment))
            ->assertOk()
            ->assertSee('Edit Shareholder Payment')
            ->assertSee('Full Outstanding')
            ->assertSee('Partial Payment Amount (BDT)')
            ->assertDontSee('name="amount"')
            ->assertSee('View current receipt');

        $this->actingAs($user)
            ->put(route('shareholder-payments.update', $payment), $this->paymentData(
                $shareholder,
                $agreement,
                [$installment->id => '200.00']
            ))
            ->assertRedirect(route('shareholder-payments.show', $payment));

        $this->assertSame('200.00', $payment->fresh()->allocated_amount);
        $this->assertSame('200.00', $payment->fresh()->amount);
        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $installment->fresh()->status);

        $this->actingAs($user)
            ->delete(route('shareholder-payments.destroy', $payment))
            ->assertRedirect(route('shareholder-payments.index'));

        $this->assertSoftDeleted('shareholder_payments', ['id' => $payment->id]);
        $this->assertSame('0.00', $installment->fresh()->paid_amount);
        $this->assertSame(InvestmentInstallment::STATUS_PENDING, $installment->fresh()->status);
    }

    public function test_it_generates_receipts_and_refunds_restore_installment_balances(): void
    {
        $user = $this->createUser();
        [$agreement, $shareholder] = $this->createAgreement('AG-PAY-05', '1000.00');
        $installment = $this->createInstallment($agreement, 1, '500.00');

        $this->actingAs($user)
            ->post(route('shareholder-payments.store'), $this->paymentData(
                $shareholder,
                $agreement,
                [$installment->id => '500.00']
            ))
            ->assertRedirect();

        $payment = ShareholderPayment::query()->firstOrFail();
        $paymentAllocation = $payment->allocations()->firstOrFail();

        $this->actingAs($user)
            ->get(route('shareholder-payments.show', $payment))
            ->assertOk()
            ->assertSee('Generate Receipt')
            ->assertDontSee('onclick="window.print()"');

        $this->actingAs($user)
            ->get(route('shareholder-refunds.create'))
            ->assertOk()
            ->assertSee('Full Refund')
            ->assertSee('Partial Refund Amount (BDT)')
            ->assertSee('data-refundable-amount="500.00"', false)
            ->assertDontSee('name="amount"');

        $this->actingAs($user)
            ->post(route('payment-receipts.store', $payment))
            ->assertRedirect();

        $receipt = ShareholderPaymentReceipt::query()->firstOrFail();
        $this->assertStringStartsWith('RCP-', $receipt->receipt_no);
        $this->assertSame(0, $receipt->reprint_count);
        $this->assertSame('500.00', $receipt->payment_snapshot['allocations'][0]['installment_amount']);

        config([
            'company.address' => 'Nirmanic Office Address',
            'company.phone' => '01700000000',
            'company.email' => 'accounts@nirmanic.example',
        ]);

        $this->actingAs($user)
            ->get(route('payment-receipts.print', $receipt))
            ->assertOk()
            ->assertSee('PAYMENT RECEIPT')
            ->assertSee('Nirmanic Office Address')
            ->assertSee('accounts@nirmanic.example')
            ->assertSee('Installment Amount')
            ->assertSee('Five hundred taka only');
        $this->assertSame(1, $receipt->fresh()->reprint_count);

        $this->actingAs($user)
            ->post(route('shareholder-refunds.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'shareholder_payment_id' => $payment->id,
                'refund_date' => '2027-01-10',
                'amount' => '999.00',
                'refund_method' => 'bank_transfer',
                'refund_reason' => 'Excess Payment',
                'transaction_reference' => 'REF-TEST-1',
                'allocations' => [$paymentAllocation->id => '200.00'],
            ])
            ->assertRedirect();

        $refund = ShareholderRefund::query()->firstOrFail();
        $this->assertSame('200.00', $refund->amount);
        $this->assertSame('300.00', $installment->fresh()->paid_amount);
        $this->assertSame(InvestmentInstallment::STATUS_PARTIAL_PAID, $installment->fresh()->status);

        $this->actingAs($user)
            ->put(route('shareholder-refunds.update', $refund), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'shareholder_payment_id' => $payment->id,
                'refund_date' => '2027-01-10',
                'amount' => '777.00',
                'refund_method' => 'bank_transfer',
                'refund_reason' => 'Excess Payment',
                'allocations' => [$paymentAllocation->id => '150.00'],
            ])
            ->assertRedirect(route('shareholder-refunds.show', $refund));

        $this->assertSame('150.00', $refund->fresh()->amount);
        $this->assertSame('350.00', $installment->fresh()->paid_amount);

        $this->actingAs($user)
            ->from(route('shareholder-refunds.create'))
            ->post(route('shareholder-refunds.store'), [
                'shareholder_id' => $shareholder->id,
                'investment_agreement_id' => $agreement->id,
                'shareholder_payment_id' => $payment->id,
                'refund_date' => '2027-01-11',
                'refund_method' => 'bank_transfer',
                'refund_reason' => 'Excess Payment',
                'allocations' => [$paymentAllocation->id => '350.01'],
            ])
            ->assertRedirect(route('shareholder-refunds.create'))
            ->assertSessionHasErrors('allocations');

        $this->actingAs($user)
            ->patch(route('shareholder-refunds.cancel', $refund))
            ->assertRedirect();

        $this->assertSame(ShareholderRefund::STATUS_CANCELLED, $refund->fresh()->status);
        $this->assertSame('500.00', $installment->fresh()->paid_amount);
        $this->assertSame(InvestmentInstallment::STATUS_PAID, $installment->fresh()->status);
    }

    private function createUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('Super Admin');

        return $user;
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
            'project_name' => 'Payment Test Project',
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
            'down_payment' => '0.00',
            'payment_duration' => 12,
            'status' => 1,
        ]);

        return [$agreement, $shareholder];
    }

    private function createInstallment(InvestmentAgreement $agreement, int $number, string $amount): InvestmentInstallment
    {
        return $agreement->installments()->create([
            'installment_no' => $number,
            'amount' => $amount,
            'due_date' => '2027-01-01',
        ]);
    }

    private function paymentData(
        ShareHolders $shareholder,
        InvestmentAgreement $agreement,
        array $allocations
    ): array {
        return [
            'shareholder_id' => $shareholder->id,
            'investment_agreement_id' => $agreement->id,
            'payment_date' => '2027-01-01',
            'payment_method' => 'bank_transfer',
            'transaction_reference' => null,
            'allocations' => $allocations,
        ];
    }
}
