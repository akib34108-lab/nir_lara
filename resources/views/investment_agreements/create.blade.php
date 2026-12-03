@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">

                        @if($errors->any())
                            <div class="alert alert-danger">
                                <strong>Please correct the highlighted fields.</strong>
                            </div>
                        @endif

                        <form class="forms-sample"
                              method="POST"
                              action="{{ route('investment-agreements.store') }}"
                              enctype="multipart/form-data">

                            @csrf

                            {{-- Agreement Information --}}
                            <h5 class="mb-3">Investment Agreement Information</h5>
                            <hr>

                            {{-- Shareholder & Flat --}}
                            <div class="form-group row">

                                <div class="col-md-6">
                                    <label class="col-form-label" for="shareholder_id">
                                        Shareholder <span class="text-danger">*</span>
                                    </label>

                                    <select id="shareholder_id"
                                            name="shareholder_id"
                                            class="form-control"
                                            required>
                                        <option value="">Select Shareholder</option>

                                        @foreach($shareholders as $shareHolder)
                                            <option value="{{ $shareHolder->id }}"
                                                {{ old('shareholder_id') == $shareHolder->id ? 'selected' : '' }}>
                                                {{ $shareHolder->shareholder_code }} - {{ $shareHolder->name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('shareholder_id')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-6">
                                    <label class="col-sm-3 col-form-label">Flat <span class="text-danger">*</span></label>
                                        <select name="flat_id" class="form-control" required>
                                            <option value="">Select Flat</option>

                                            @foreach($flats as $flat)
                                                <option value="{{ $flat->id }}"
                                                    {{ old('flat_id') == $flat->id ? 'selected' : '' }}>
                                                    {{ $flat->floor->building->name ?? 'N/A' }}
                                                    -
                                                    {{ $flat->flat_number }}
                                                </option>
                                            @endforeach
                                        </select>

                                        @error('flat_id')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                </div>

                            </div>

                            {{-- Agreement No & Date --}}
                            <div class="form-group row">

                                <div class="col-md-4">
                                    <label class="col-form-label" for="agreement_no">
                                        Agreement No <span class="text-danger">*</span>
                                    </label>

                                    <input id="agreement_no"
                                           type="text"
                                           name="agreement_no"
                                           class="form-control"
                                           value="{{ old('agreement_no') }}"
                                           placeholder="Enter agreement number"
                                           required>

                                    @error('agreement_no')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="agreement_date">
                                        Agreement Date <span class="text-danger">*</span>
                                    </label>

                                    <input id="agreement_date"
                                           type="date"
                                           name="agreement_date"
                                           class="form-control"
                                           value="{{ old('agreement_date') }}"
                                           required>

                                    @error('agreement_date')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                                <div class="col-md-4">
                                    <label class="col-form-label" for="agreement_file">
                                        Agreement File
                                    </label>

                                    <input id="agreement_file"
                                           type="file"
                                           name="agreement_file"
                                           class="form-control"
                                           accept=".pdf">

                                    <small class="text-muted">
                                        Allowed: PDF (Maximum 5 MB)
                                    </small>

                                    @error('agreement_file')
                                        <small class="text-danger d-block">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            {{-- Amount Information --}}
                            <h5 class="mb-3 mt-4">Financial Information</h5>
                            <hr>

                            <div class="form-group row">

                                <div class="col-md-4">
                                    <label class="col-form-label" for="total_amount">
                                        Total Amount <span class="text-danger">*</span>
                                    </label>

                                    <input id="total_amount"
                                           type="number"
                                           name="total_amount"
                                           class="form-control"
                                           value="{{ old('total_amount') }}"
                                           placeholder="Enter total amount"
                                           min="0"
                                           step="0.01"
                                           required>

                                    @error('total_amount')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="down_payment">
                                        Down Payment
                                    </label>

                                    <input id="down_payment"
                                           type="number"
                                           name="down_payment"
                                           class="form-control"
                                           value="{{ old('down_payment', 0) }}"
                                           placeholder="Enter down payment"
                                           min="0"
                                           step="0.01">

                                    @error('down_payment')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="payment_duration">
                                        Payment Duration (Months) <span class="text-danger">*</span>
                                    </label>

                                    <select id="payment_duration"
                                            name="payment_duration"
                                            class="form-control"
                                            required>
                                        <option value="">Select Duration</option>
                                        @foreach([6, 12, 18, 24, 30, 36] as $month)
                                            <option value="{{ $month }}"
                                                {{ old('payment_duration') == $month ? 'selected' : '' }}>
                                                {{ $month }} Months
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('payment_duration')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>

                            </div>

                            {{-- Status & File --}}
                            <div class="form-group row">
                                <div class="col-md-4">
                                    <label class="col-form-label" for="remaining_amount">
                                        Remaining Amount
                                    </label>

                                    <input id="remaining_amount"
                                        type="text"
                                        class="form-control"
                                        value="0.00"
                                        readonly>
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="monthly_installment">
                                        Monthly Installment
                                    </label>

                                    <input id="monthly_installment"
                                        type="text"
                                        class="form-control"
                                        value="0.00"
                                        readonly>
                                </div>

                                <div class="col-md-4">
                                    <label class="col-form-label" for="status">
                                        Status <span class="text-danger">*</span>
                                    </label>

                                    <select id="status"
                                            name="status"
                                            class="form-control"
                                            required>

                                        <option value="1" {{ old('status', 1) == 1 ? 'selected' : '' }}>
                                            Active
                                        </option>

                                        <option value="2" {{ old('status') == 2 ? 'selected' : '' }}>
                                            Completed
                                        </option>

                                        <option value="3" {{ old('status') == 3 ? 'selected' : '' }}>
                                            Cancelled
                                        </option>

                                    </select>

                                    @error('status')
                                        <small class="text-danger">{{ $message }}</small>
                                    @enderror
                                </div>
                            </div>

                            {{-- Description --}}
                            <h5 class="mb-3 mt-4">Additional Information</h5>
                            <hr>

                            <div class="form-group">
                                <label class="col-form-label" for="description">
                                    Description
                                </label>

                                <textarea id="description"
                                          name="description"
                                          class="form-control"
                                          rows="4"
                                          placeholder="Enter agreement description">{{ old('description') }}</textarea>

                                @error('description')
                                    <small class="text-danger">{{ $message }}</small>
                                @enderror
                            </div>

                            <hr>

                            {{-- Buttons --}}
                            <button type="submit" class="btn btn-primary mr-2">
                                <i class="ti-save"></i> Save Agreement
                            </button>

                            <a href="{{ route('investment-agreements.index') }}"
                               class="btn btn-light">
                                <i class="ti-arrow-left"></i> Cancel
                            </a>

                        </form>

                    </div>
                </div>
            </div>
        </div>
    </div>
<script>
    document.addEventListener('DOMContentLoaded', function () {

        const totalAmount = document.getElementById('total_amount');
        const downPayment = document.getElementById('down_payment');
        const paymentDuration = document.getElementById('payment_duration');

        const remainingAmount = document.getElementById('remaining_amount');
        const monthlyInstallment = document.getElementById('monthly_installment');

        function calculateInstallment() {

            const total = parseFloat(totalAmount.value) || 0;
            const down = parseFloat(downPayment.value) || 0;
            const duration = parseInt(paymentDuration.value) || 0;

            const remaining = Math.max(0, total - down);

            remainingAmount.value = remaining.toFixed(2);

            if (duration > 0 && remaining >= 0) {
                monthlyInstallment.value = (remaining / duration).toFixed(2);
            } else {
                monthlyInstallment.value = '0.00';
            }
        }

        totalAmount.addEventListener('input', calculateInstallment);
        downPayment.addEventListener('input', calculateInstallment);
        paymentDuration.addEventListener('change', calculateInstallment);

        calculateInstallment();
    });
</script>
@include('layouts.partials.footer')
