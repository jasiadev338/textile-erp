@extends('layouts.app')
@section('title', 'Stock balances')
@section('content')
<form class="d-flex gap-2 mb-3" method="get">
    <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Product name or SKU">
    <select name="warehouse_id" class="form-select" onchange="this.form.submit()">
        <option value="">All warehouses</option>
        @foreach($warehouses as $w)<option value="{{ $w->id }}" @selected(request('warehouse_id') == $w->id)>{{ $w->name }}</option>@endforeach
    </select>
    <button class="btn btn-outline-secondary">Filter</button>
</form>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Product</th><th>Warehouse</th><th>Batch</th><th>Quality</th><th class="num">On hand</th><th class="num">Reserved</th><th class="num">Avg cost</th><th class="num">Value</th></tr></thead>
    <tbody>
    @forelse($rows as $b)
        <tr>
            <td>{{ $b->product->sku }} — {{ $b->product->name }}</td><td>{{ $b->warehouse->name }}</td>
            <td><a href="{{ route('inventory.trace', $b->batch_id) }}">{{ $b->batch->batch_number }}</a></td>
            <td>@include('partials.status', ['status' => $b->batch->quality_status])</td>
            <td class="num">{{ (float) $b->quantity_on_hand }}</td><td class="num">{{ (float) $b->quantity_reserved }}</td>
            <td class="num">{{ number_format($b->avg_cost, 2) }}</td><td class="num">{{ number_format($b->value, 2) }}</td>
        </tr>
    @empty
        <tr><td colspan="8" class="text-center text-muted py-4">No stock on hand.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
