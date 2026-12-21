<form method="POST" action="{{ $formAction }}" enctype="multipart/form-data">
    @csrf
    @if($isEdit) @method('PUT') @endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="form-group row">
        <div class="col-md-4"><label>Shareholder <span class="text-danger">*</span></label><select id="refund_shareholder_id" name="shareholder_id" class="form-control" required><option value="">Select Shareholder</option>@foreach($shareholders as $shareholder)<option value="{{ $shareholder->id }}" {{ old('shareholder_id', $refund?->shareholder_id) == $shareholder->id ? 'selected' : '' }}>{{ $shareholder->shareholder_code }} - {{ $shareholder->name }}</option>@endforeach</select>@error('shareholder_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-4"><label>Investment Agreement <span class="text-danger">*</span></label><select id="refund_agreement_id" name="investment_agreement_id" class="form-control" required><option value="">Select Agreement</option>@foreach($agreements as $agreement)<option value="{{ $agreement->id }}" data-shareholder-id="{{ $agreement->shareholder_id }}" {{ old('investment_agreement_id', $refund?->investment_agreement_id) == $agreement->id ? 'selected' : '' }}>{{ $agreement->agreement_no }}</option>@endforeach</select>@error('investment_agreement_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
        <div class="col-md-4"><label>Original Payment <span class="text-danger">*</span></label><select id="refund_payment_id" name="shareholder_payment_id" class="form-control" required><option value="">Select Original Payment</option>@foreach($payments as $payment)<option value="{{ $payment->id }}" data-shareholder-id="{{ $payment->shareholder_id }}" data-agreement-id="{{ $payment->investment_agreement_id }}" {{ old('shareholder_payment_id', $refund?->shareholder_payment_id) == $payment->id ? 'selected' : '' }}>{{ $payment->payment_reference }} - {{ number_format((float) $payment->amount, 2) }} BDT</option>@endforeach</select>@error('shareholder_payment_id')<small class="text-danger">{{ $message }}</small>@enderror</div>
    </div>
    <div class="form-group row">
        <div class="col-md-4"><label>Refund Date <span class="text-danger">*</span></label><input type="date" name="refund_date" class="form-control" value="{{ old('refund_date', $refund?->refund_date?->format('Y-m-d') ?? today()->format('Y-m-d')) }}" required></div>
        <div class="col-md-4"><label>Refund Method <span class="text-danger">*</span></label><select name="refund_method" class="form-control" required><option value="">Select Method</option>@foreach(\App\Models\ShareholderRefund::METHODS as $method => $label)<option value="{{ $method }}" {{ old('refund_method', $refund?->refund_method) === $method ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-4"><label>Transaction Reference</label><input type="text" name="transaction_reference" class="form-control" value="{{ old('transaction_reference', $refund?->transaction_reference) }}"></div>
    </div>
    <div class="form-group row">
        <div class="col-md-6"><label>Refund Reason <span class="text-danger">*</span></label><select name="refund_reason" class="form-control" required><option value="">Select Reason</option>@foreach(\App\Models\ShareholderRefund::REASONS as $reason => $label)<option value="{{ $label }}" {{ old('refund_reason', $refund?->refund_reason) === $label ? 'selected' : '' }}>{{ $label }}</option>@endforeach</select></div>
        <div class="col-md-6"><label>Supporting Document</label><input type="file" name="document" class="form-control" accept=".pdf,.jpg,.jpeg,.png">@if($refund?->document_path)<a href="{{ Storage::disk('public')->url($refund->document_path) }}" target="_blank">View current document</a>@endif</div>
    </div>
    <div class="form-group"><label>Notes</label><textarea name="notes" rows="3" class="form-control">{{ old('notes', $refund?->notes) }}</textarea></div>
    <h5>Installment Allocation Refunds</h5>
    <p class="text-muted">Select Full Refund to fill the remaining refundable balance, or enter a partial amount. The refund total is calculated from these allocations.</p>
    @error('allocations')<div class="alert alert-danger">{{ $message }}</div>@enderror
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>Payment Allocation</th><th>Installment</th><th>Original Allocated Amount</th><th>Available to Refund</th><th>Full Refund</th><th>Partial Refund Amount (BDT)</th></tr></thead>
            <tbody id="refund-allocation-rows">
            @if($refundBalances === [])
                <tr><td colspan="6" class="text-center">No refundable payment allocations are available.</td></tr>
            @else
            @foreach($payments as $payment)
                @foreach($payment->allocations as $allocation)
                    @if(isset($refundBalances[$allocation->id]))
                        @php($availableRefund = $refundBalances[$allocation->id])
                        @php($refundValue = old('allocations.'.$allocation->id, $currentAllocations->get($allocation->id)))
                        <tr class="refund-allocation-row"
                            data-shareholder-id="{{ $payment->shareholder_id }}"
                            data-agreement-id="{{ $payment->investment_agreement_id }}"
                            data-payment-id="{{ $payment->id }}"
                            data-refundable-amount="{{ $availableRefund }}">
                            <td>{{ $payment->payment_reference }}</td>
                            <td>#{{ $allocation->installment?->installment_no ?? 'N/A' }}</td>
                            <td>{{ number_format((float) $allocation->amount, 2) }} BDT</td>
                            <td>{{ number_format((float) $availableRefund, 2) }} BDT</td>
                            <td>
                                <input type="checkbox" class="refund-full-allocation"
                                       aria-label="Refund the remaining balance for installment {{ $allocation->installment?->installment_no ?? 'N/A' }}"
                                       {{ $refundValue !== null && number_format((float) $refundValue, 2, '.', '') === number_format((float) $availableRefund, 2, '.', '') ? 'checked' : '' }}>
                            </td>
                            <td>
                                <input type="number" min="0.01" step="0.01" max="{{ $availableRefund }}"
                                       name="allocations[{{ $allocation->id }}]"
                                       class="form-control refund-allocation-amount"
                                       value="{{ $refundValue }}">
                                @error('allocations.'.$allocation->id)<small class="text-danger">{{ $message }}</small>@enderror
                            </td>
                        </tr>
                    @endif
                @endforeach
            @endforeach
            @endif
            </tbody>
        </table>
    </div>
    <button type="submit" class="btn btn-primary"><i class="ti-save"></i> {{ $isEdit ? 'Update Refund' : 'Save Refund' }}</button>
    <a href="{{ route('shareholder-refunds.index') }}" class="btn btn-light">Cancel</a>
</form>

@push('scripts')
<script>
$(function () {
    const $shareholder = $('#refund_shareholder_id');
    const $agreement = $('#refund_agreement_id');
    const $payment = $('#refund_payment_id');
    function refreshOptions() {
        $agreement.find('option[data-shareholder-id]').each(function () { $(this).prop('hidden', $shareholder.val() && String($(this).data('shareholder-id')) !== String($shareholder.val())); });
        $payment.find('option[data-payment-id], option[data-shareholder-id]').each(function () {
            const show = (!$shareholder.val() || String($(this).data('shareholder-id')) === String($shareholder.val()))
                && (!$agreement.val() || String($(this).data('agreement-id')) === String($agreement.val()));
            $(this).prop('hidden', !show);
        });
        $('.refund-allocation-row').each(function () {
            const matches = $payment.val() && String($(this).data('payment-id')) === String($payment.val());
            $(this).toggle(matches);
            if (!matches) {
                $(this).find('.refund-allocation-amount').val('');
                $(this).find('.refund-full-allocation').prop('checked', false);
            }
        });
    }

    $('.refund-allocation-row').on('change', '.refund-full-allocation', function () {
        const $checkbox = $(this);
        const $row = $checkbox.closest('.refund-allocation-row');
        const $amount = $row.find('.refund-allocation-amount');
        const fullRefund = Number($row.data('refundable-amount')).toFixed(2);

        if ($checkbox.is(':checked')) {
            $amount.val(fullRefund);
        } else if (Number($amount.val()).toFixed(2) === fullRefund) {
            $amount.val('');
        }
    });

    $('.refund-allocation-row').on('input', '.refund-allocation-amount', function () {
        const $amount = $(this);
        const $row = $amount.closest('.refund-allocation-row');
        const fullRefund = Number($row.data('refundable-amount')).toFixed(2);

        if (Number($amount.val()).toFixed(2) !== fullRefund) {
            $row.find('.refund-full-allocation').prop('checked', false);
        }
    });

    $shareholder.on('change', refreshOptions);
    $agreement.on('change', refreshOptions);
    $payment.on('change', refreshOptions);
    refreshOptions();
});
</script>
@endpush
