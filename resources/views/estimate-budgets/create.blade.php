@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Create Estimate Budget</h4>
                <p class="card-description">Choose a Site and allocate its existing Project Budget by category.</p>
                @include('estimate-budgets._form')
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
