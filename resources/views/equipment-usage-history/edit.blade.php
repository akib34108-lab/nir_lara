@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper">
    @include('equipment.partials.alerts')
    <div class="card"><div class="card-body"><h4 class="card-title">Edit Usage Record</h4>@include('equipment-usage-history.partials.form', ['equipmentUsageHistory' => $equipmentUsageHistory])</div></div>
</div>
@include('layouts.partials.footer')
