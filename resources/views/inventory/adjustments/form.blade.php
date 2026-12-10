@extends('layouts.app')
@section('title', 'New stock count / adjustment')
@section('content')
<form method="post" action="{{ route('inventory.adjustments.store') }}">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Warehouse</label>
            <select name="warehouse_id" id="warehouse_id" class="form-select" required><option value="">—</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Count date</label><input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', now()->toDateString()) }}"></div>
        <div class="col-md-4"><label class="form-label">Reason</label><input name="reason" class="form-control" required maxlength="120" placeholder="e.g. Monthly physical count" value="{{ old('reason') }}"></div>
    </div></div>
    <div class="card mb-3"><div class="card-header">Counted quantities <span class="text-muted small">— system quantity is captured automatically; a manager must approve before stock changes</span></div><div class="card-body">
        @include('partials.lines', ['name' => 'items', 'products' => $products, 'units' => $units, 'rows' => old('items', []), 'warehouseField' => 'warehouse_id',
            'cols' => [['product_id','Product','product'],['batch_id','Batch','batch'],['counted_quantity','Counted qty','number'],['unit_id','Unit','unit']]])
    </div></div>
    <button class="btn btn-primary">Submit for approval</button>
</form>
@endsection
