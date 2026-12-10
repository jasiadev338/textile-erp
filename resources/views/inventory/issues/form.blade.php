@extends('layouts.app')
@section('title', 'Issue material')
@section('content')
<form method="post" action="{{ route('inventory.issues.store') }}">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">Issue from warehouse</label>
            <select name="warehouse_id" id="warehouse_id" class="form-select" required><option value="">—</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">To department</label>
            <select name="department_id" class="form-select"><option value="">—</option>
                @foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', now()->toDateString()) }}"></div>
        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea></div>
    </div></div>
    <div class="card mb-3"><div class="card-header">Items</div><div class="card-body">
        @include('partials.lines', ['name' => 'items', 'products' => $products, 'units' => $units, 'rows' => old('items', []), 'warehouseField' => 'warehouse_id',
            'cols' => [['product_id','Product','product'],['batch_id','Batch','batch'],['quantity','Qty','number'],['unit_id','Unit','unit']]])
    </div></div>
    <button class="btn btn-primary">Post issue</button>
</form>
@endsection
