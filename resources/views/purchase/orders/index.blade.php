@extends('layouts.app')
@section('title', 'Purchase orders')
@section('content')
<div class="d-flex justify-content-between mb-3">
    <form class="d-flex gap-2" method="get">
        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="PO number or supplier">
        <select name="status" class="form-select" onchange="this.form.submit()">
            <option value="">All statuses</option>
            @foreach(['draft','submitted','approved','partially_received','received','rejected','returned','cancelled'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst(str_replace('_',' ',$s)) }}</option>
            @endforeach
        </select>
        <button class="btn btn-outline-secondary">Filter</button>
    </form>
    @if(auth()->user()->hasPermission('purchase.create'))
        <a href="{{ route('purchase-orders.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New PO</a>
    @endif
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>PO #</th><th>Date</th><th>Supplier</th><th class="num">Total</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($orders as $o)
        <tr>
            <td><a href="{{ route('purchase-orders.show', $o) }}">{{ $o->document_number }}</a></td>
            <td>{{ $o->transaction_date->format('d M Y') }}</td>
            <td>{{ $o->supplier->supplier_name }}</td>
            <td class="num">{{ number_format($o->total_amount, 2) }}</td>
            <td>@include('partials.status', ['status' => $o->status])</td>
        </tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">No purchase orders.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $orders->links() }}</div>
@endsection
