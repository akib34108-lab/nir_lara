@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="main-panel">
    <div class="content-wrapper">
        <div class="card">
            <div class="card-body">
                <h4 class="card-title">Edit Estimate Budget</h4>
                <p class="card-description">Update the category allocations for this Site.</p>
                @include('estimate-budgets._form')
            </div>
        </div>
    </div>
@include('layouts.partials.footer')
