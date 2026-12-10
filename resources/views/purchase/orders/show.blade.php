@extends('layouts.app')
@section('title', $po->document_number)
@section('content')
@php($u = auth()->user())
<div class="d-flex flex-wrap gap-2 mb-3 align-items-center">
    @include('partials.status', ['status' => $po->status])
    <div class="ms-auto d-flex gap-2">
        @if($po->isStatus('draft','returned'))
            @if($u->hasPermission('purchase.edit'))<a class="btn btn-outline-primary" href="{{ route('purchase-orders.edit', $po) }}">Edit</a>@endif
            @if($u->hasPermission('purchase.submit'))
                <form method="post" action="{{ route('purchase-orders.submit', $po) }}">@csrf<button class="btn btn-primary">Submit for approval</button></form>
            @endif
        @endif
        @if($po->canReceive() && $u->hasPermission('purchase.receive'))
            <a class="btn btn-success" href="{{ route('purchase-orders.receive', $po) }}"><i class="bi bi-box-arrow-in-down"></i> Receive goods</a>
        @endif
        @if(! $po->isStatus('cancelled','closed','received') && $u->hasPermission('purchase.cancel'))
            <form method="post" action="{{ route('purchase-orders.cancel', $po) }}" class="d-flex gap-1" onsubmit="return confirm('Cancel this order?')">
                @csrf <input name="reason" class="form-control form-control-sm" placeholder="Reason" required>
                <button class="btn btn-sm btn-outline-danger">Cancel PO</button>
            </form>
        @endif
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-8"><div class="card h-100"><div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Supplier</dt><dd class="col-sm-9">{{ $po->supplier->supplier_name }}</dd>
            <dt class="col-sm-3">Receiving warehouse</dt><dd class="col-sm-9">{{ $po->warehouse->name }}</dd>
            <dt class="col-sm-3">PO date</dt><dd class="col-sm-9">{{ $po->transaction_date->format('d M Y') }}</dd>
            <dt class="col-sm-3">Expected</dt><dd class="col-sm-9">{{ optional($po->expected_date)->format('d M Y') ?? '—' }}</dd>
            <dt class="col-sm-3">Remarks</dt><dd class="col-sm-9">{{ $po->remarks ?: '—' }}</dd>
        </dl>
    </div></div></div>
    <div class="col-md-4"><div class="card h-100"><div class="card-body">
        <div class="d-flex justify-content-between"><span>Subtotal</span><span>{{ number_format($po->subtotal, 2) }}</span></div>
        <div class="d-flex justify-content-between"><span>Tax</span><span>{{ number_format($po->tax_amount, 2) }}</span></div>
        <hr class="my-2"><div class="d-flex justify-content-between fw-semibold fs-5"><span>Total</span><span>{{ number_format($po->total_amount, 2) }}</span></div>
    </div></div></div>
</div>

<div class="card mb-3"><div class="card-header">Items</div><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Product</th><th class="num">Ordered</th><th class="num">Received</th><th class="num">Remaining</th><th>Unit</th><th class="num">Price</th><th class="num">Line total</th></tr></thead>
    <tbody>
    @foreach($po->items as $i)
        <tr><td>{{ $i->product->sku }} — {{ $i->product->name }}</td>
            <td class="num">{{ (float) $i->quantity }}</td><td class="num">{{ (float) $i->received_quantity }}</td>
            <td class="num">{{ $i->remaining }}</td><td>{{ $i->unit->abbreviation }}</td>
            <td class="num">{{ number_format($i->unit_price, 2) }}</td><td class="num">{{ number_format($i->line_total, 2) }}</td></tr>
    @endforeach
    </tbody></table></div></div>

<div class="row g-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-header">Goods receipts</div>
        <ul class="list-group list-group-flush">
            @forelse($po->receipts as $g)
                <li class="list-group-item d-flex justify-content-between"><span>{{ $g->document_number }} · {{ $g->transaction_date->format('d M Y') }}</span>@include('partials.status', ['status' => $g->status])</li>
            @empty<li class="list-group-item text-muted">None yet.</li>@endforelse
        </ul></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-header">History</div>
        <ul class="list-group list-group-flush">
            @foreach($history as $h)
                <li class="list-group-item small">{{ \Carbon\Carbon::parse($h->created_at)->format('d M H:i') }} — {{ $h->from_status ?? 'new' }} → <strong>{{ $h->to_status }}</strong>@if($h->remarks) · {{ $h->remarks }}@endif</li>
            @endforeach
            @foreach(optional($po->workflowInstance)->approvals ?? [] as $a)
                <li class="list-group-item small text-muted">Approval {{ $a->status }} by {{ $a->actor->name ?? '—' }}@if($a->remarks) · {{ $a->remarks }}@endif</li>
            @endforeach
        </ul></div></div>
</div>
@endsection
