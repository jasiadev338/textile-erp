@extends('layouts.app')
@section('title', 'Stock ledger')
@section('content')
<form class="row g-2 mb-3" method="get">
    <div class="col-md-3"><select name="product_id" class="form-select"><option value="">All products</option>
        @foreach($products as $p)<option value="{{ $p->id }}" @selected(request('product_id') == $p->id)>{{ $p->sku }} — {{ $p->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="warehouse_id" class="form-select"><option value="">All warehouses</option>
        @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach</select></div>
    <div class="col-md-2"><select name="transaction_type" class="form-select"><option value="">All types</option>
        @foreach(['GRN','ISSUE','TRANSFER_OUT','TRANSFER_IN','ADJUST','REVERSAL'] as $t)<option @selected(request('transaction_type') === $t)>{{ $t }}</option>@endforeach</select></div>
    <div class="col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-1"><button class="btn btn-outline-secondary w-100">Go</button></div>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm table-hover mb-0">
    <thead><tr><th>Date</th><th>Doc #</th><th>Type</th><th>Product</th><th>Warehouse</th><th>Batch</th><th class="num">In</th><th class="num">Out</th><th class="num">Unit cost</th><th class="num">Value</th></tr></thead>
    <tbody>
    @forelse($rows as $m)
        <tr><td>{{ $m->transaction_date->format('d M Y') }}</td><td>{{ $m->transaction_number }}</td><td>{{ $m->transaction_type }}</td>
            <td>{{ $m->product->name }}</td><td>{{ $m->warehouse->name }}</td><td>{{ $m->batch->batch_number }}</td>
            <td class="num">{{ (float) $m->quantity_in ?: '' }}</td><td class="num">{{ (float) $m->quantity_out ?: '' }}</td>
            <td class="num">{{ number_format($m->unit_cost, 2) }}</td><td class="num">{{ number_format($m->total_value, 2) }}</td></tr>
    @empty<tr><td colspan="10" class="text-center text-muted py-4">No movements match.</td></tr>@endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
