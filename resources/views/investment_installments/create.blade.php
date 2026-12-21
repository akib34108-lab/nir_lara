@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap">
                            <h4 class="card-title mb-0">Create Investment Installments</h4>
                            <a href="{{ route('investment-installments.index') }}" class="btn btn-light">
                                <i class="ti-arrow-left"></i> Back to List
                            </a>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ $errors->first() }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                                    <span aria-hidden="true">&times;</span>
                                </button>
                            </div>
                        @endif

                        <form class="forms-sample" method="POST" action="{{ route('investment-installments.store') }}">
                            @csrf

                            <h5 class="mb-3">Investment Agreement</h5>
                            <hr>
                            <div class="form-group row">
                                <div class="col-md-6">
                                    <label class="col-form-label" for="shareholder_id">
                                        Shareholder <span class="text-danger">*</span>
                                    </label>
                                    <select id="shareholder_id" name="shareholder_id" class="form-control" required>
                                        <option value="">Select Shareholder</option>
                                        @foreach($shareholders as $shareholder)
                                            <option value="{{ $shareholder->id }}"
                                                {{ old('shareholder_id', request('shareholder_id')) == $shareholder->id ? 'selected' : '' }}>
                                                {{ $shareholder->shareholder_code }} - {{ $shareholder->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('shareholder_id') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="col-form-label" for="investment_agreement_id">
                                        Investment Agreement <span class="text-danger">*</span>
                                    </label>
                                    <select id="investment_agreement_id"
                                            name="investment_agreement_id"
                                            class="form-control"
                                            required
                                            disabled>
                                        <option value="">Select Shareholder First</option>
                                        @foreach($agreements as $agreement)
                                            <option value="{{ $agreement->id }}"
                                                data-shareholder-id="{{ $agreement->shareholder_id }}"
                                                data-total="{{ $agreement->total_amount }}"
                                                data-down-payment="{{ $agreement->down_payment ?? 0 }}"
                                                data-scheduled="{{ $agreement->installments_sum_amount ?? 0 }}"
                                                data-next-number="{{ ((int) $agreement->installments_max_installment_no) + 1 }}"
                                                {{ old('investment_agreement_id', request('investment_agreement_id')) == $agreement->id ? 'selected' : '' }}>
                                                {{ $agreement->agreement_no }} -
                                                {{ $agreement->shareholder->shareholder_code ?? 'N/A' }} -
                                                {{ $agreement->shareholder->name ?? 'N/A' }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('investment_agreement_id') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>

                            <div id="schedule-summary" class="alert alert-info d-none">
                                Agreement Investment: <strong><span id="agreement-total">0.00</span> BDT</strong>
                                <span class="mx-2">|</span>
                                Down Payment: <strong><span id="down-payment">0.00</span> BDT</strong>
                                <span class="mx-2">|</span>
                                Already Scheduled: <strong><span id="already-scheduled">0.00</span> BDT</strong>
                                <span class="mx-2">|</span>
                                Remaining to Schedule: <strong><span id="remaining-schedule">0.00</span> BDT</strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="mb-0">Installment Schedule</h5>
                                <button type="button" id="add-installment" class="btn btn-outline-primary btn-sm">
                                    <i class="ti-plus"></i> Add Installment
                                </button>
                            </div>

                            <div id="installment-rows">
                                @php($oldRows = old('installments', [['installment_no' => '', 'amount' => '', 'due_date' => '', 'note' => '']]))
                                @foreach($oldRows as $index => $row)
                                    <div class="card border mb-3 installment-row">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <h6 class="mb-0 installment-title">Installment</h6>
                                                <button type="button" class="btn btn-light btn-sm remove-installment" aria-label="Remove installment">
                                                    <i class="ti-trash"></i>
                                                </button>
                                            </div>
                                            <div class="form-group row mb-0">
                                                <div class="col-md-3">
                                                    <label>Installment No. <span class="text-danger">*</span></label>
                                                    <input type="number" min="1" name="installments[{{ $index }}][installment_no]"
                                                           class="form-control installment-number" value="{{ $row['installment_no'] ?? '' }}" required>
                                                    @error("installments.$index.installment_no") <small class="text-danger">{{ $message }}</small> @enderror
                                                </div>
                                                <div class="col-md-3">
                                                    <label>Amount (BDT) <span class="text-danger">*</span></label>
                                                    <input type="number" min="0.01" step="0.01" name="installments[{{ $index }}][amount]"
                                                           class="form-control installment-amount" value="{{ $row['amount'] ?? '' }}" required>
                                                    @error("installments.$index.amount") <small class="text-danger">{{ $message }}</small> @enderror
                                                </div>
                                                <div class="col-md-3">
                                                    <label>Due Date <span class="text-danger">*</span></label>
                                                    <input type="date" name="installments[{{ $index }}][due_date]"
                                                           class="form-control" value="{{ $row['due_date'] ?? '' }}" required>
                                                    @error("installments.$index.due_date") <small class="text-danger">{{ $message }}</small> @enderror
                                                </div>
                                                <div class="col-md-3">
                                                    <label>Note</label>
                                                    <input type="text" name="installments[{{ $index }}][note]"
                                                           class="form-control" value="{{ $row['note'] ?? '' }}">
                                                    @error("installments.$index.note") <small class="text-danger">{{ $message }}</small> @enderror
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="mt-4">
                                <button type="submit" class="btn btn-primary mr-2">
                                    <i class="ti-save"></i> Save Installments
                                </button>
                                <a href="{{ route('investment-installments.index') }}" class="btn btn-light">Cancel</a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@push('scripts')
<script>
    $(function () {
        const $shareholder = $('#shareholder_id');
        const $agreement = $('#investment_agreement_id');
        const $rows = $('#installment-rows');
        let nextIndex = {{ empty($oldRows) ? 0 : max(array_keys($oldRows)) + 1 }};

        const formatAmount = (value) => Number(value || 0).toLocaleString('en-BD', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function updateAgreementOptions() {
            const shareholderId = $shareholder.val();
            $agreement.find('option').each(function () {
                const $option = $(this);
                const optionShareholder = $option.data('shareholder-id');
                $option.prop('hidden', Boolean(optionShareholder) && String(optionShareholder) !== String(shareholderId));
            });

            if (!shareholderId) {
                $agreement.val('').prop('disabled', true);
                $('#schedule-summary').addClass('d-none');
                return;
            }

            $agreement.prop('disabled', false);
            if ($agreement.find(':selected').data('shareholder-id') != shareholderId) {
                $agreement.val('');
            }
            updateScheduleSummary();
        }

        function updateScheduleSummary() {
            const $option = $agreement.find(':selected');
            if (!$option.val()) {
                $('#schedule-summary').addClass('d-none');
                return;
            }

            const total = Number($option.data('total') || 0);
            const downPayment = Number($option.data('down-payment') || 0);
            const scheduled = Number($option.data('scheduled') || 0);
            const added = $rows.find('.installment-amount').toArray()
                .reduce((sum, input) => sum + Number(input.value || 0), 0);
            $('#agreement-total').text(formatAmount(total));
            $('#down-payment').text(formatAmount(downPayment));
            $('#already-scheduled').text(formatAmount(scheduled));
            $('#remaining-schedule').text(formatAmount(total - downPayment - scheduled - added));
            $('#schedule-summary').toggleClass('alert-danger', scheduled + added > total - downPayment)
                .toggleClass('alert-info', scheduled + added <= total - downPayment)
                .removeClass('d-none');
        }

        function updateRowTitles() {
            $rows.find('.installment-row').each(function (index) {
                $(this).find('.installment-title').text('Installment ' + (index + 1));
                $(this).find('.remove-installment').prop('disabled', $rows.find('.installment-row').length === 1);
            });
        }

        $shareholder.on('change', updateAgreementOptions);
        $agreement.on('change', function () {
            const firstRow = $rows.find('.installment-row').first();
            if (!firstRow.find('.installment-number').val()) {
                firstRow.find('.installment-number').val($agreement.find(':selected').data('next-number') || 1);
            }
            updateScheduleSummary();
        });
        $rows.on('input', '.installment-amount', updateScheduleSummary);
        $rows.on('click', '.remove-installment', function () {
            if ($rows.find('.installment-row').length > 1) {
                $(this).closest('.installment-row').remove();
                updateRowTitles();
                updateScheduleSummary();
            }
        });

        $('#add-installment').on('click', function () {
            const nextNumber = Number($agreement.find(':selected').data('next-number') || 1)
                + $rows.find('.installment-row').length;
            const row = `
                <div class="card border mb-3 installment-row">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="mb-0 installment-title">Installment</h6>
                            <button type="button" class="btn btn-light btn-sm remove-installment" aria-label="Remove installment"><i class="ti-trash"></i></button>
                        </div>
                        <div class="form-group row mb-0">
                            <div class="col-md-3"><label>Installment No. <span class="text-danger">*</span></label><input type="number" min="1" name="installments[${nextIndex}][installment_no]" class="form-control installment-number" value="${nextNumber}" required></div>
                            <div class="col-md-3"><label>Amount (BDT) <span class="text-danger">*</span></label><input type="number" min="0.01" step="0.01" name="installments[${nextIndex}][amount]" class="form-control installment-amount" required></div>
                            <div class="col-md-3"><label>Due Date <span class="text-danger">*</span></label><input type="date" name="installments[${nextIndex}][due_date]" class="form-control" required></div>
                            <div class="col-md-3"><label>Note</label><input type="text" name="installments[${nextIndex}][note]" class="form-control"></div>
                        </div>
                    </div>
                </div>`;
            $rows.append(row);
            nextIndex++;
            updateRowTitles();
        });

        updateAgreementOptions();
        updateRowTitles();
        updateScheduleSummary();
    });
</script>
@endpush

@include('layouts.partials.footer')
