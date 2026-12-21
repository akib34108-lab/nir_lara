<form class="forms-sample" method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
    @csrf
    @if($isEdit)
        @method('PUT')
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ $errors->first() }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <h5 class="mb-3">Payment Information</h5>
    <hr>
    <div class="form-group row">
        <div class="col-md-6">
            <label class="col-form-label" for="shareholder_id">Shareholder <span class="text-danger">*</span></label>
            <select id="shareholder_id" name="shareholder_id" class="form-control" required>
                <option value="">Select Shareholder</option>
                @foreach($shareholders as $shareholder)
                    <option value="{{ $shareholder->id }}"
                        {{ old('shareholder_id', $payment?->shareholder_id) == $shareholder->id ? 'selected' : '' }}>
                        {{ $shareholder->shareholder_code }} - {{ $shareholder->name }}
                    </option>
                @endforeach
            </select>
            @error('shareholder_id') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="col-md-6">
            <label class="col-form-label" for="investment_agreement_id">Investment Agreement <span class="text-danger">*</span></label>
            <select id="investment_agreement_id" name="investment_agreement_id" class="form-control" required disabled>
                <option value="">Select Shareholder First</option>
                @foreach($agreements as $agreement)
                    <option value="{{ $agreement->id }}"
                        data-shareholder-id="{{ $agreement->shareholder_id }}"
                        {{ old('investment_agreement_id', $payment?->investment_agreement_id) == $agreement->id ? 'selected' : '' }}>
                        {{ $agreement->agreement_no }} -
                        {{ $agreement->shareholder->shareholder_code ?? 'N/A' }} -
                        {{ $agreement->shareholder->name ?? 'N/A' }}
                    </option>
                @endforeach
            </select>
            @error('investment_agreement_id') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="form-group row">
        <div class="col-md-4">
            <label class="col-form-label" for="payment_date">Payment Date <span class="text-danger">*</span></label>
            <input id="payment_date" type="date" name="payment_date" class="form-control"
                   value="{{ old('payment_date', $payment?->payment_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required>
            @error('payment_date') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="col-md-4">
            <label class="col-form-label" for="payment_method">Payment Method <span class="text-danger">*</span></label>
            <select id="payment_method" name="payment_method" class="form-control" required>
                <option value="">Select Method</option>
                @foreach(\App\Models\ShareholderPayment::METHODS as $method => $label)
                    <option value="{{ $method }}"
                        {{ old('payment_method', $payment?->payment_method) === $method ? 'selected' : '' }}>
                        {{ $label }}
                    </option>
                @endforeach
            </select>
            @error('payment_method') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="col-md-4">
            <label class="col-form-label" for="transaction_reference">Transaction ID / Reference</label>
            <input id="transaction_reference" type="text" name="transaction_reference" class="form-control"
                   value="{{ old('transaction_reference', $payment?->transaction_reference) }}">
            @error('transaction_reference') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
    </div>

    <div class="form-group row">
        <div class="col-md-6">
            <label class="col-form-label" for="notes">Payment Notes</label>
            <textarea id="notes" name="notes" rows="3" class="form-control">{{ old('notes', $payment?->notes) }}</textarea>
            @error('notes') <small class="text-danger">{{ $message }}</small> @enderror
        </div>
        <div class="col-md-6">
            <label class="col-form-label" for="receipt">Payment Receipt / Supporting Document</label>
            <input id="receipt" type="file" name="receipt" class="form-control" accept=".pdf,.jpg,.jpeg,.png">
            <small class="form-text text-muted">PDF, JPG, JPEG, or PNG (maximum 5 MB).</small>
            @if($payment?->receipt_path)
                <a class="d-block mt-2" href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($payment->receipt_path) }}" target="_blank" rel="noopener">
                    View current receipt
                </a>
            @endif
            @error('receipt') <small class="text-danger d-block">{{ $message }}</small> @enderror
        </div>
    </div>

    <h5 class="mb-3">Installment Allocations</h5>
    <p class="text-muted">Check Full Outstanding to fill an installment's remaining balance automatically, or enter a partial amount. The payment total is calculated from these allocations.</p>
    @error('allocations') <div class="alert alert-danger">{{ $message }}</div> @enderror
    <div class="table-responsive">
        <table class="table table-hover">
            <thead>
                <tr>
                    <th>Installment</th>
                    <th>Due Date</th>
                    <th>Installment Amount</th>
                    <th>Available to Allocate</th>
                    <th>Full Outstanding</th>
                    <th>Partial Payment Amount (BDT)</th>
                </tr>
            </thead>
            <tbody id="payment-installment-rows">
                @forelse($installments as $installment)
                    @php($maxAllocation = $allocationBalances[$installment->id])
                    <tr class="payment-installment-row"
                        data-agreement-id="{{ $installment->investment_agreement_id }}"
                        data-outstanding="{{ $maxAllocation }}">
                        <td>
                            <strong>{{ $installment->agreement->agreement_no ?? 'N/A' }}</strong>
                            <br><small class="text-muted">Installment #{{ $installment->installment_no }}</small>
                        </td>
                        <td>{{ $installment->due_date->format('d M, Y') }}</td>
                        <td>{{ number_format((float) $installment->amount, 2) }} BDT</td>
                        <td>{{ number_format((float) $maxAllocation, 2) }} BDT</td>
                        <td>
                            @php($allocationValue = old('allocations.'.$installment->id, $currentAllocations->get($installment->id)))
                            <input type="checkbox" class="allocation-full-balance"
                                   aria-label="Allocate the full outstanding balance for installment {{ $installment->installment_no }}"
                                   {{ $allocationValue !== null && number_format((float) $allocationValue, 2, '.', '') === number_format((float) $maxAllocation, 2, '.', '') ? 'checked' : '' }}>
                        </td>
                        <td>
                            <input type="number" min="0.01" step="0.01" max="{{ $maxAllocation }}"
                                   name="allocations[{{ $installment->id }}]" class="form-control allocation-amount"
                                   value="{{ $allocationValue }}">
                            @error('allocations.'.$installment->id) <small class="text-danger">{{ $message }}</small> @enderror
                        </td>
                    </tr>
                @empty
                    <tr>                    <td colspan="6" class="text-center">No installment balance is available for allocation.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @error('allocations.*') <small class="text-danger d-block">{{ $message }}</small> @enderror

    <div class="mt-4">
        <button type="submit" class="btn btn-primary mr-2">
            <i class="ti-save"></i> {{ $isEdit ? 'Update Payment' : 'Save Payment' }}
        </button>
        <a href="{{ route('shareholder-payments.index') }}" class="btn btn-light">Cancel</a>
    </div>
</form>

@push('scripts')
<script>
    $(function () {
        const $shareholder = $('#shareholder_id');
        const $agreement = $('#investment_agreement_id');
        const $allocationRows = $('.payment-installment-row');

        function refreshAgreementOptions() {
            const shareholderId = $shareholder.val();
            $agreement.find('option').each(function () {
                const $option = $(this);
                const optionShareholderId = $option.data('shareholder-id');
                $option.prop('hidden', Boolean(optionShareholderId)
                    && String(optionShareholderId) !== String(shareholderId));
            });

            if (!shareholderId) {
                $agreement.val('').prop('disabled', true);
                refreshInstallmentRows();
                return;
            }

            $agreement.prop('disabled', false);
            if ($agreement.find(':selected').data('shareholder-id') != shareholderId) {
                $agreement.val('');
            }
            refreshInstallmentRows();
        }

        function refreshInstallmentRows() {
            const agreementId = $agreement.val();
            $allocationRows.each(function () {
                const $row = $(this);
                const rowMatchesAgreement = String($row.data('agreement-id')) === String(agreementId);
                $row.toggle(Boolean(agreementId) && rowMatchesAgreement);
                if (!rowMatchesAgreement) {
                    $row.find('.allocation-amount').val('');
                    $row.find('.allocation-full-balance').prop('checked', false);
                }
            });
        }

        $allocationRows.on('change', '.allocation-full-balance', function () {
            const $checkbox = $(this);
            const $row = $checkbox.closest('.payment-installment-row');
            const $amount = $row.find('.allocation-amount');
            const fullOutstanding = Number($row.data('outstanding')).toFixed(2);

            if ($checkbox.is(':checked')) {
                $amount.val(fullOutstanding);
            } else if (Number($amount.val()).toFixed(2) === fullOutstanding) {
                $amount.val('');
            }
        });

        $allocationRows.on('input', '.allocation-amount', function () {
            const $amount = $(this);
            const $row = $amount.closest('.payment-installment-row');
            const fullOutstanding = Number($row.data('outstanding')).toFixed(2);

            if (Number($amount.val()).toFixed(2) !== fullOutstanding) {
                $row.find('.allocation-full-balance').prop('checked', false);
            }
        });

        $shareholder.on('change', refreshAgreementOptions);
        $agreement.on('change', refreshInstallmentRows);
        refreshAgreementOptions();
    });
</script>
@endpush
