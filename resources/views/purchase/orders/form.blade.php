@extends('layouts.app')
@section('title', $po->exists ? 'Edit ' . $po->document_number : 'New purchase order')
@section('content')
<form method="post" action="{{ $po->exists ? route('purchase-orders.update', $po) : route('purchase-orders.store') }}">
    @csrf
    @if($po->exists) @method('PUT') @endif

    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-4">
            <label class="form-label">Supplier</label>
            <select name="supplier_id" class="form-select" required>
                <option value="">—</option>
                @foreach($suppliers as $s)<option value="{{ $s->id }}" @selected(old('supplier_id', $po->supplier_id) == $s->id)>{{ $s->supplier_name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Factory</label>
            <select name="factory_id" id="factory_id" class="form-select" required>
                @foreach($factories as $f)<option value="{{ $f->id }}" @selected(old('factory_id', $po->factory_id) == $f->id)>{{ $f->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label">Receiving warehouse</label>
            <select name="warehouse_id" class="form-select" required>
                @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(old('warehouse_id', $po->warehouse_id) == $w->id)>{{ $w->name }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-3"><label class="form-label">PO date</label>
            <input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', optional($po->transaction_date)->toDateString()) }}"></div>
        <div class="col-md-3"><label class="form-label">Expected delivery</label>
            <input type="date" name="expected_date" class="form-control" value="{{ old('expected_date', optional($po->expected_date)->toDateString()) }}"></div>
        <div class="col-md-3"><label class="form-label">Supplier ref.</label>
            <input name="reference_number" class="form-control" value="{{ old('reference_number', $po->reference_number) }}"></div>
        <div class="col-md-3"><label class="form-label">Over-receipt tolerance %</label>
            <input type="number" step="0.01" min="0" max="100" name="over_receipt_tolerance_pct" class="form-control" value="{{ old('over_receipt_tolerance_pct', (float) $po->over_receipt_tolerance_pct) }}"></div>
        <div class="col-12"><label class="form-label">Remarks</label>
            <textarea name="remarks" rows="2" class="form-control">{{ old('remarks', $po->remarks) }}</textarea></div>
    </div></div>

    <div class="card mb-3"><div class="card-header">Items</div><div class="card-body">
        @include('partials.lines', [
            'name' => 'items', 'products' => $products, 'units' => $units,
            'rows' => old('items', $po->exists ? $po->items->map->only(['product_id','unit_id','quantity','unit_price','discount','tax_rate'])->all() : []),
            'cols' => [['product_id','Product','product'],['quantity','Qty','number'],['unit_id','Unit','unit'],
                       ['unit_price','Unit price','number'],['discount','Discount (amount)','number'],['tax_rate','Tax %','number']],
        ])
    </div></div>

    <button class="btn btn-primary">Save as draft</button>
    <a href="{{ route('purchase-orders.index') }}" class="btn btn-outline-secondary">Cancel</a>
</form>
@endsection
