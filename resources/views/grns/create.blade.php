@include('layouts.partials.header')
@include('layouts.partials.navbar')
@include('layouts.partials.sidebar')
<div class="content-wrapper"><div class="row"><div class="col-lg-12 grid-margin stretch-card"><div class="card"><div class="card-body"><h4 class="card-title">Create GRN</h4><hr>
<form method="POST" action="{{ route('grns.store') }}">@csrf
<div class="form-group row"><div class="col-md-6"><label>Approved Purchase Order</label><select name="purchase_order_id" id="purchase-order-select" class="form-control" required><option value="">Select Purchase Order</option>@foreach($purchaseOrders as $purchaseOrder)<option value="{{ $purchaseOrder->id }}" {{ old('purchase_order_id',$selectedOrder?->id) == $purchaseOrder->id ? 'selected' : '' }}>{{ $purchaseOrder->po_number }} - {{ $purchaseOrder->supplier->company_name }}</option>@endforeach</select>@error('purchase_order_id')<small class="text-danger">{{ $message }}</small>@enderror</div><div class="col-md-6"><label>Warehouse/Location</label><input type="text" name="warehouse_name" class="form-control" value="{{ old('warehouse_name') }}" placeholder="Enter warehouse name" required>@error('warehouse_name')<small class="text-danger">{{ $message }}</small>@enderror</div></div>
<div class="form-group row"><div class="col-md-6"><label>Received Date</label><input type="date" name="received_date" class="form-control" value="{{ old('received_date',now()->format('Y-m-d')) }}" required></div><div class="col-md-6"><label>Notes</label><textarea name="notes" class="form-control" rows="2">{{ old('notes') }}</textarea></div></div>
<hr><h5>Received Items</h5>
@if($selectedOrder)
@foreach($selectedOrder->items as $index=>$item)<div class="form-group row"><input type="hidden" name="items[{{ $index }}][purchase_order_item_id]" value="{{ $item->id }}"><input type="hidden" name="items[{{ $index }}][material_id]" value="{{ $item->material_id }}"><div class="col-md-5"><label>{{ $item->material->name }}</label><input type="text" class="form-control" value="{{ $item->material->material_code }}" readonly></div><div class="col-md-3"><label>Ordered</label><input type="text" class="form-control" value="{{ number_format($item->ordered_quantity,3) }}" readonly></div><div class="col-md-4"><label>Received Quantity</label><input type="number" name="items[{{ $index }}][received_quantity]" class="form-control" value="{{ old('items.'.$index.'.received_quantity',$item->ordered_quantity) }}" min="0.001" step="0.001" required></div></div>@endforeach
@else<div class="alert alert-info">Select an approved purchase order to load received items.</div>@endif
@error('items')<small class="text-danger d-block mb-2">{{ $message }}</small>@enderror
<button type="submit" class="btn btn-primary"><i class="ti-save"></i> Save GRN</button><a href="{{ route('grns.index') }}" class="btn btn-light">Cancel</a>
</form></div></div></div></div>
@push('scripts')<script>document.getElementById('purchase-order-select').addEventListener('change',function(){window.location.href='{{ route('grns.create') }}?purchase_order='+this.value;});</script>@endpush
@include('layouts.partials.footer')
