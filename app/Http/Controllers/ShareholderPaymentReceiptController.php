<?php

namespace App\Http\Controllers;

use App\Models\InvestmentInstallment;
use App\Models\ShareholderPayment;
use App\Models\ShareholderPaymentReceipt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ShareholderPaymentReceiptController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'in:Issued,Void'],
        ]);

        $receipts = ShareholderPaymentReceipt::query()
            ->with(['payment.shareholder', 'payment.agreement', 'issuer'])
            ->when($validated['search'] ?? null, function ($query, $search) {
                $query->where('receipt_no', 'like', "%{$search}%")
                    ->orWhereHas('payment', function ($paymentQuery) use ($search) {
                        $paymentQuery->where('transaction_reference', 'like', "%{$search}%")
                            ->orWhereHas('shareholder', fn ($shareholder) => $shareholder
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('shareholder_code', 'like', "%{$search}%"));
                    });
            })
            ->when($validated['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->latest('issued_at')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('shareholder_payment_receipts.index', compact('receipts'));
    }

    public function store(ShareholderPayment $shareholderPayment)
    {
        $receipt = DB::transaction(function () use ($shareholderPayment) {
            $payment = ShareholderPayment::query()
                ->with(['shareholder', 'agreement', 'allocations.installment', 'creator'])
                ->lockForUpdate()
                ->findOrFail($shareholderPayment->getKey());

            $receipt = ShareholderPaymentReceipt::create([
                'shareholder_payment_id' => $payment->getKey(),
                'receipt_no' => $this->nextReceiptNumber(),
                'status' => ShareholderPaymentReceipt::STATUS_ISSUED,
                'issued_at' => now(),
                'reprint_count' => 0,
                'payment_snapshot' => [
                    'payment_reference' => $payment->payment_reference,
                    'payment_date' => $payment->payment_date->format('Y-m-d'),
                    'amount' => (string) $payment->amount,
                    'payment_method' => ShareholderPayment::METHODS[$payment->payment_method] ?? $payment->payment_method,
                    'transaction_reference' => $payment->transaction_reference,
                    'notes' => $payment->notes,
                    'shareholder' => [
                        'code' => $payment->shareholder->shareholder_code ?? null,
                        'name' => $payment->shareholder->name ?? null,
                        'phone' => $payment->shareholder->phone ?? null,
                        'email' => $payment->shareholder->email ?? null,
                        'present_address' => $payment->shareholder->present_address ?? null,
                    ],
                    'agreement' => [
                        'agreement_no' => $payment->agreement->agreement_no ?? null,
                    ],
                    'allocations' => $payment->allocations->map(fn ($allocation) => [
                        'installment_no' => $allocation->installment->installment_no ?? null,
                        'installment_amount' => $allocation->installment->amount ?? null,
                        'amount' => (string) $allocation->amount,
                        'due_date' => $allocation->installment?->due_date?->format('Y-m-d'),
                    ])->all(),
                ],
                'issued_by' => Auth::id(),
            ]);

            return $receipt;
        });

        return redirect()
            ->route('payment-receipts.show', $receipt)
            ->with('success', 'Payment receipt generated successfully.');
    }

    public function show(ShareholderPaymentReceipt $paymentReceipt)
    {
        $paymentReceipt->load([
            'payment.shareholder',
            'payment.agreement',
            'payment.allocations.installment',
            'issuer',
        ]);

        return view('shareholder_payment_receipts.show', compact('paymentReceipt'));
    }

    public function print(ShareholderPaymentReceipt $paymentReceipt)
    {
        $paymentReceipt->update([
            'reprint_count' => $paymentReceipt->reprint_count + 1,
            'last_reprinted_at' => now(),
        ]);

        $paymentReceipt->load([
            'payment.shareholder',
            'payment.agreement',
            'payment.allocations.installment',
            'issuer',
        ]);

        $snapshot = $paymentReceipt->payment_snapshot ?? [];
        $installmentAmounts = $paymentReceipt->payment?->allocations
            ->mapWithKeys(fn ($allocation) => [
                (string) ($allocation->installment?->installment_no ?? '') =>
                    (string) ($allocation->installment?->amount ?? ''),
            ]) ?? collect();

        $snapshot['allocations'] = collect($snapshot['allocations'] ?? [])
            ->map(function (array $allocation) use ($installmentAmounts) {
                $allocation['installment_amount'] ??= $installmentAmounts->get(
                    (string) ($allocation['installment_no'] ?? '')
                );

                return $allocation;
            })
            ->all();

        $amountInWords = $this->amountInWords(
            (string) ($snapshot['amount'] ?? $paymentReceipt->payment?->amount ?? '0.00')
        );

        return view('shareholder_payment_receipts.print', compact(
            'paymentReceipt',
            'snapshot',
            'amountInWords'
        ));
    }

    private function nextReceiptNumber(): string
    {
        do {
            $number = 'RCP-'.now()->format('Ymd').'-'.strtoupper(Str::random(6));
        } while (ShareholderPaymentReceipt::withTrashed()->where('receipt_no', $number)->exists());

        return $number;
    }

    private function amountInWords(string $amount): string
    {
        $amountCents = InvestmentInstallment::toCents($amount);
        $taka = intdiv($amountCents, 100);
        $poisha = $amountCents % 100;
        $words = ucfirst($this->integerInWords($taka)).' taka';

        if ($poisha > 0) {
            $words .= ' and '.$this->integerInWords($poisha).' poisha';
        }

        return $words.' only';
    }

    private function integerInWords(int $number): string
    {
        if ($number === 0) {
            return 'zero';
        }

        $scales = ['', 'thousand', 'million', 'billion', 'trillion'];
        $groups = [];
        $scale = 0;

        while ($number > 0) {
            $group = $number % 1000;
            if ($group > 0) {
                $groups[] = trim($this->hundredsInWords($group).' '.$scales[$scale]);
            }

            $number = intdiv($number, 1000);
            $scale++;
        }

        return implode(' ', array_reverse($groups));
    }

    private function hundredsInWords(int $number): string
    {
        $ones = [
            0 => 'zero', 1 => 'one', 2 => 'two', 3 => 'three', 4 => 'four',
            5 => 'five', 6 => 'six', 7 => 'seven', 8 => 'eight', 9 => 'nine',
            10 => 'ten', 11 => 'eleven', 12 => 'twelve', 13 => 'thirteen',
            14 => 'fourteen', 15 => 'fifteen', 16 => 'sixteen', 17 => 'seventeen',
            18 => 'eighteen', 19 => 'nineteen',
        ];
        $tens = [
            2 => 'twenty', 3 => 'thirty', 4 => 'forty', 5 => 'fifty',
            6 => 'sixty', 7 => 'seventy', 8 => 'eighty', 9 => 'ninety',
        ];
        $words = [];

        if ($number >= 100) {
            $words[] = $ones[intdiv($number, 100)].' hundred';
            $number %= 100;
        }

        if ($number >= 20) {
            $words[] = $tens[intdiv($number, 10)];
            $number %= 10;
        }

        if ($number > 0) {
            $words[] = $ones[$number];
        }

        return implode(' ', $words);
    }
}
