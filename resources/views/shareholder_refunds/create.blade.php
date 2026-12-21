@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')

<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Create Shareholder Refund</h4>
                @include('shareholder_refunds.partials.form', [
                    'formAction' => route('shareholder-refunds.store'),
                    'isEdit' => false,
                ])
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
