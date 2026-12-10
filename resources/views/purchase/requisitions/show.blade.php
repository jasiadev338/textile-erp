@extends('layouts.app')
@section('title', $pr->document_number)
@section('content')
<div class="d-flex gap-2 mb-3 align-items-center">
    @include('partials.status', ['status' => $pr->status])
    @if($pr->isStatus('draft','returned') && auth()->user()->hasPermission('purchase.submit'))
        <form method="post" action="{{ route('requisitions.submit', $pr) }}" class="ms-auto">@csrf<button class="btn btn-primary">Submit for approval</button></form>
    @endif
</div>
<div class="card mb-3"><div class="card-body">
    <div class="row"><div class="col-md-4"><strong>Factory</strong><br>{{ $pr->factory->name }}</div>
        <div class="col-md-4"><strong>Date</strong><br>{{ $pr->transaction_date->format('d M Y') }}</div>
        <div class="col-md-4"><strong>Required by</strong><br>{{ optional($pr->required_date)->format('d M Y') ?? '—' }}</div></div>
    @if($pr->remarks)<p class="mt-3 mb-0">{{ $pr->remarks }}</p>@endif
</div></div>
<div class="card mb-3"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Product</th><th class="num">Qty</th><th>Unit</th><th>Note</th></tr></thead>
    <tbody>@foreach($pr->items as $i)<tr><td>{{ $i->product->sku }} — {{ $i->product->name }}</td><td class="num">{{ (float) $i->quantity }}</td><td>{{ $i->unit->abbreviation }}</td><td>{{ $i->remarks }}</td></tr>@endforeach</tbody>
</table></div></div>
<div class="card"><div class="card-header">History</div><ul class="list-group list-group-flush">
    @foreach($history as $h)<li class="list-group-item small">{{ \Carbon\Carbon::parse($h->created_at)->format('d M H:i') }} — {{ $h->from_status ?? 'new' }} → <strong>{{ $h->to_status }}</strong>@if($h->remarks) · {{ $h->remarks }}@endif</li>@endforeach
</ul></div>
@endsection
