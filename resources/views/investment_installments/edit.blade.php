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
                            <h4 class="card-title mb-0">Edit Investment Installment</h4>
                            <a href="{{ route('investment-installments.show', $investmentInstallment) }}" class="btn btn-light">
                                <i class="ti-arrow-left"></i> Back to Details
                            </a>
                        </div>

                        @if($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                {{ $errors->first() }}
                                <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                            </div>
                        @endif

                        @if($hasAllocations)
                            <div class="alert alert-info">
                                A payment allocation exists. Agreement and installment number are locked; amount cannot be reduced below
                                {{ number_format((float) $paidAmount, 2) }} BDT.
                            </div>
                        @endif

                        <form class="forms-sample" method="POST" action="{{ route('investment-installments.update', $investmentInstallment) }}">
                            @csrf
                            @method('PUT')

                            <div class="form-group row">
                                <div class="col-md-6">
                                    <label class="col-form-label">Shareholder <span class="text-danger">*</span></label>
                                    @if($hasAllocations)
                                        <input type="text" class="form-control" value="{{ $investmentInstallment->agreement->shareholder->shareholder_code }} - {{ $investmentInstallment->agreement->shareholder->name }}" disabled>
                                        <input type="hidden" name="shareholder_id" value="{{ $investmentInstallment->agreement->shareholder_id }}">
                                    @else
                                        <select id="shareholder_id" name="shareholder_id" class="form-control" required>
                                            <option value="">Select Shareholder</option>
                                            @foreach($shareholders as $shareholder)
                                                <option value="{{ $shareholder->id }}"
                                                    {{ old('shareholder_id', $investmentInstallment->agreement->shareholder_id) == $shareholder->id ? 'selected' : '' }}>
                                                    {{ $shareholder->shareholder_code }} - {{ $shareholder->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('shareholder_id') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="col-form-label" for="investment_agreement_id">Investment Agreement <span class="text-danger">*</span></label>
                                    @if($hasAllocations)
                                        <input type="text" class="form-control" value="{{ $investmentInstallment->agreement->agreement_no }}" disabled>
                                        <input type="hidden" name="investment_agreement_id" value="{{ $investmentInstallment->investment_agreement_id }}">
                                    @else
                                        <select id="investment_agreement_id" name="investment_agreement_id" class="form-control" required>
                                            @foreach($agreements as $agreement)
                                                <option value="{{ $agreement->id }}"
                                                    data-shareholder-id="{{ $agreement->shareholder_id }}"
                                                    {{ old('investment_agreement_id', $investmentInstallment->investment_agreement_id) == $agreement->id ? 'selected' : '' }}>
                                                    {{ $agreement->agreement_no }} - {{ $agreement->shareholder->shareholder_code ?? 'N/A' }} -
                                                    {{ $agreement->shareholder->name ?? 'N/A' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    @endif
                                    @error('investment_agreement_id') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>

                            <div class="form-group row">
                                <div class="col-md-3">
                                    <label class="col-form-label" for="installment_no">Installment No. <span class="text-danger">*</span></label>
                                    <input id="installment_no" type="number" min="1" name="installment_no"
                                           class="form-control" value="{{ old('installment_no', $investmentInstallment->installment_no) }}"
                                           {{ $hasAllocations ? 'disabled' : '' }} required>
                                    @if($hasAllocations)
                                        <input type="hidden" name="installment_no" value="{{ $investmentInstallment->installment_no }}">
                                    @endif
                                    @error('installment_no') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="col-form-label" for="amount">Amount (BDT) <span class="text-danger">*</span></label>
                                    <input id="amount" type="number" min="{{ $hasAllocations ? $paidAmount : '0.01' }}" step="0.01"
                                           name="amount" class="form-control" value="{{ old('amount', $investmentInstallment->amount) }}" required>
                                    @error('amount') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="col-form-label" for="due_date">Due Date <span class="text-danger">*</span></label>
                                    <input id="due_date" type="date" name="due_date" class="form-control"
                                           value="{{ old('due_date', $investmentInstallment->due_date->format('Y-m-d')) }}" required>
                                    @error('due_date') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                                <div class="col-md-3">
                                    <label class="col-form-label" for="note">Note</label>
                                    <input id="note" type="text" name="note" class="form-control"
                                           value="{{ old('note', $investmentInstallment->note) }}">
                                    @error('note') <small class="text-danger">{{ $message }}</small> @enderror
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary mr-2"><i class="ti-save"></i> Update Installment</button>
                            <a href="{{ route('investment-installments.show', $investmentInstallment) }}" class="btn btn-light">Cancel</a>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

@if(! $hasAllocations)
    @push('scripts')
    <script>
        $(function () {
            const $shareholder = $('#shareholder_id');
            const $agreement = $('#investment_agreement_id');
            function filterAgreements() {
                const shareholderId = $shareholder.val();
                $agreement.find('option').each(function () {
                    const $option = $(this);
                    $option.prop('hidden', String($option.data('shareholder-id')) !== String(shareholderId));
                });
                if ($agreement.find(':selected').data('shareholder-id') != shareholderId) {
                    $agreement.val('');
                }
            }
            $shareholder.on('change', filterAgreements);
            filterAgreements();
        });
    </script>
    @endpush
@endif

@include('layouts.partials.footer')
