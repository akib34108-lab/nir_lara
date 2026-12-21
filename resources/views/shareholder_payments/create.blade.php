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
                            <h4 class="card-title mb-0">Record Shareholder Payment</h4>
                            <a href="{{ route('shareholder-payments.index') }}" class="btn btn-light">
                                <i class="ti-arrow-left"></i> Back to List
                            </a>
                        </div>

                        @include('shareholder_payments.partials.form', [
                            'formAction' => route('shareholder-payments.store'),
                            'isEdit' => false,
                        ])
                    </div>
                </div>
            </div>
        </div>
    </div>

@include('layouts.partials.footer')
