@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="row">
            <div class="col-md-12 grid-margin stretch-card">
                <div class="card">
                    <div class="card-body">

                        <h4 class="card-title">Create Investment Agreement</h4>
                        <p class="card-description">The agreement amount and Flat share are calculated from the selected Site's current eligible Flat count.</p>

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
                                    <label class="col-form-label" for="flat_id">Flat <span class="text-danger">*</span></label>
                                        <select id="flat_id"
                                                name="flat_id"
                                                class="form-control"
                                                data-allocation-url="{{ route('investment-agreements.allocation', ['flat' => '__FLAT__']) }}"
                                                required>
                                            <option value="">Select Flat</option>

                                            @foreach($flats as $flat)
                                                <option value="{{ $flat->id }}"
                                                    {{ old('flat_id') == $flat->id ? 'selected' : '' }}>
                                                    {{ $flat->floor->building->site->project_name ?? 'N/A' }}
                                                    - {{ $flat->floor->building->name ?? 'N/A' }}
                                                    - {{ $flat->floor->name ?? 'N/A' }}
                                                    - {{ $flat->flat_number }}
                                                </option>
                                            @endforeach
                                        </select>

                                        @error('flat_id')
                                            <small class="text-danger">{{ $message }}</small>
                                        @enderror
                                </div>

                            </div>

                            <div id="allocation-error" class="alert alert-danger d-none" role="alert"></div>
                            <div class="card border mb-4">
                                <div class="card-body">
                                    <h5 class="card-title">Automatic Flat Share Allocation</h5>
                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <small class="text-muted d-block">Selected Site</small>
                                            <strong id="allocation-site">Select a Flat</strong>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <small class="text-muted d-block">Selected Building</small>
                                            <strong id="allocation-building">—</strong>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <small class="text-muted d-block">Selected Floor / Flat</small>
                                            <strong id="allocation-flat">—</strong>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <small class="text-muted d-block">Total Site Project Budget</small>
                                            <strong><span id="allocation-budget">0.00</span> BDT</strong>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <small class="text-muted d-block">Eligible Flats at Site</small>
                                            <strong id="allocation-flat-count">0</strong>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="text-muted d-block" for="share_percentage">Flat Share Percentage</label>
                                            <input id="share_percentage" type="text" class="form-control" value="0.00000000%" readonly>
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <small class="text-muted d-block">Calculated Contribution</small>
                                            <strong><span id="allocation-contribution">0.00</span> BDT</strong>
                                        </div>
                                    </div>
                                    <div id="allocation-change-confirmation" class="alert alert-warning d-none mb-0">
                                        <p id="allocation-change-message" class="mb-2"></p>
                                        <div class="form-check">
                                            <input id="allocation_change_confirmed"
                                                   name="allocation_change_confirmed"
                                                   type="checkbox"
                                                   value="1"
                                                   class="form-check-input">
                                            <label class="form-check-label" for="allocation_change_confirmed">
                                                I reviewed the allocation change and understand existing agreements will not be changed.
                                            </label>
                                        </div>
                                        @error('allocation_change_confirmed')
                                            <small class="text-danger d-block">{{ $message }}</small>
                                        @enderror
                                    </div>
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
                                           placeholder="Calculated from Site allocation"
                                           min="0"
                                           step="0.01"
                                           readonly
                                           required>

                                    <small class="form-text text-muted">Automatically calculated from the Site Project Budget and eligible Flat count.</small>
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
    function initializeInvestmentAgreementForm() {

        const flatSelect = document.getElementById('flat_id');
        const totalAmount = document.getElementById('total_amount');
        const downPayment = document.getElementById('down_payment');
        const paymentDuration = document.getElementById('payment_duration');

        const remainingAmount = document.getElementById('remaining_amount');
        const monthlyInstallment = document.getElementById('monthly_installment');
        const allocationError = document.getElementById('allocation-error');
        const confirmationPanel = document.getElementById('allocation-change-confirmation');
        const confirmationCheckbox = document.getElementById('allocation_change_confirmed');
        let allocationRequestId = 0;
        const currency = (amount) => new Intl.NumberFormat('en-BD', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }).format(Number(amount) || 0);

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

        function clearAllocation() {
            document.getElementById('allocation-site').textContent = 'Select a Flat';
            document.getElementById('allocation-building').textContent = '—';
            document.getElementById('allocation-flat').textContent = '—';
            document.getElementById('allocation-budget').textContent = '0.00';
            document.getElementById('allocation-flat-count').textContent = '0';
            document.getElementById('share_percentage').value = '0.00000000%';
            document.getElementById('allocation-contribution').textContent = '0.00';
            totalAmount.value = '';
            confirmationPanel.classList.add('d-none');
            confirmationCheckbox.checked = false;
            calculateInstallment();
        }

        async function loadAllocation() {
            const flatId = flatSelect.value;
            const requestId = ++allocationRequestId;
            allocationError.classList.add('d-none');
            allocationError.textContent = '';
            confirmationCheckbox.checked = false;

            if (!flatId) {
                clearAllocation();
                return;
            }

            clearAllocation();
            try {
                const url = flatSelect.dataset.allocationUrl.replace('__FLAT__', encodeURIComponent(flatId));
                const response = await fetch(url, {headers: {'Accept': 'application/json'}});
                const result = await response.json();
                if (requestId !== allocationRequestId) return;

                if (!response.ok) {
                    clearAllocation();
                    allocationError.textContent = Object.values(result.errors || {}).flat().join(' ')
                        || result.message
                        || 'Allocation details could not be loaded.';
                    allocationError.classList.remove('d-none');
                    return;
                }

                document.getElementById('allocation-site').textContent = result.site;
                document.getElementById('allocation-building').textContent = result.building;
                document.getElementById('allocation-flat').textContent = `${result.floor} - ${result.flat}`;
                document.getElementById('allocation-budget').textContent = currency(result.project_budget);
                document.getElementById('allocation-flat-count').textContent = result.total_flats;
                document.getElementById('share_percentage').value = `${result.share_percentage}%`;
                document.getElementById('allocation-contribution').textContent = currency(result.contribution_amount);
                totalAmount.value = result.contribution_amount;
                confirmationPanel.classList.toggle('d-none', !result.requires_confirmation);
                document.getElementById('allocation-change-message').textContent = result.confirmation_message || '';
                calculateInstallment();
            } catch (error) {
                if (requestId !== allocationRequestId) return;
                clearAllocation();
                allocationError.textContent = 'Allocation details could not be loaded. Please try again.';
                allocationError.classList.remove('d-none');
            }
        }

        flatSelect.addEventListener('change', loadAllocation);
        if (flatSelect.value) loadAllocation();

        totalAmount.addEventListener('input', calculateInstallment);
        [totalAmount, downPayment, paymentDuration].forEach(function (field) {
            field.addEventListener('input', calculateInstallment);
            field.addEventListener('change', calculateInstallment);
        });

        calculateInstallment();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initializeInvestmentAgreementForm, { once: true });
    } else {
        initializeInvestmentAgreementForm();
    }
</script>
@include('layouts.partials.footer')
