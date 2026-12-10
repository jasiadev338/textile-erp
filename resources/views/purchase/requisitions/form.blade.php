@extends('layouts.app')
@section('title', 'New purchase requisition')
@section('content')
<form method="post" action="{{ route('requisitions.store') }}">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label">Factory</label>
            <select name="factory_id" class="form-select" required>@foreach($factories as $f)<option value="{{ $f->id }}" @selected(old('factory_id') == $f->id)>{{ $f->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Department</label>
            <select name="department_id" class="form-select"><option value="">—</option>@foreach($departments as $d)<option value="{{ $d->id }}" @selected(old('department_id') == $d->id)>{{ $d->name }}</option>@endforeach</select></div>
        <div class="col-md-3"><label class="form-label">Date</label><input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', now()->toDateString()) }}"></div>
        <div class="col-md-3"><label class="form-label">Required by</label><input type="date" name="required_date" class="form-control" value="{{ old('required_date') }}"></div>
        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea></div>
    </div></div>
    <div class="card mb-3"><div class="card-header">Items</div><div class="card-body">
        @include('partials.lines', ['name' => 'items', 'products' => $products, 'units' => $units, 'rows' => old('items', []),
            'cols' => [['product_id','Product','product'],['quantity','Qty','number'],['unit_id','Unit','unit'],['remarks','Note','text']]])
    </div></div>
    <button class="btn btn-primary">Save draft</button>
    <a href="{{ route('requisitions.index') }}" class="btn btn-outline-secondary">Cancel</a>
</form>
@endsection
