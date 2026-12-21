@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body">
        <h4 class="card-title">Edit Equipment Category</h4>
        @include('equipment-categories.partials.form', ['category' => $equipmentCategory])
    </div></div>
</div>
@include('layouts.partials.footer')
