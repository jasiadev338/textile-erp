@extends('layouts.app')
@section('title', 'New stock transfer')
@section('content')
<form method="post" action="{{ route('inventory.transfers.store') }}">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-4"><label class="form-label">From warehouse</label>
            <select name="from_warehouse_id" id="from_warehouse_id" class="form-select" required><option value="">—</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('from_warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">To warehouse</label>
            <select name="to_warehouse_id" class="form-select" required><option value="">—</option>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('to_warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
        <div class="col-md-4"><label class="form-label">Date</label><input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', now()->toDateString()) }}"></div>
        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea></div>
    </div></div>
    <div class="card mb-3"><div class="card-header">Items <span class="text-muted small">— batches load from the source warehouse</span></div><div class="card-body">
        @include('partials.lines', ['name' => 'items', 'products' => $products, 'units' => $units, 'rows' => old('items', []), 'warehouseField' => 'from_warehouse_id',
            'cols' => [['product_id','Product','product'],['batch_id','Batch','batch'],['quantity','Qty','number'],['unit_id','Unit','unit']]])
    </div></div>
    <button class="btn btn-primary">Post transfer</button>
    <a href="{{ route('inventory.transfers') }}" class="btn btn-outline-secondary">Cancel</a>
</form>
@endsection
