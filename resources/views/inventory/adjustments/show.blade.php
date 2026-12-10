@extends('layouts.app')
@section('title', $adj->document_number)
@section('content')
<div class="d-flex gap-2 mb-3 align-items-center">
    @include('partials.status', ['status' => $adj->status])
    <span class="text-muted">{{ $adj->warehouse->name }} · {{ $adj->transaction_date->format('d M Y') }} · {{ $adj->reason }}</span>
    @if($adj->isStatus('approved') && auth()->user()->hasPermission('inventory.adjust'))
        <form method="post" action="{{ route('inventory.adjustments.post', $adj) }}" class="ms-auto" onsubmit="return confirm('Post this adjustment to stock?')">
            @csrf<button class="btn btn-success">Post to stock</button></form>
    @endif
</div>
<div class="card mb-3"><div class="table-responsive"><table class="table mb-0">
    <thead><tr><th>Product</th><th>Batch</th><th class="num">System</th><th class="num">Counted</th><th class="num">Difference</th><th class="num">Value impact</th></tr></thead>
    <tbody>
    @foreach($adj->items as $i)
        <tr><td>{{ $i->product->name }}</td><td>{{ $i->batch->batch_number }}</td><td class="num">{{ (float) $i->system_quantity }}</td><td class="num">{{ (float) $i->counted_quantity }}</td>
            <td class="num {{ $i->difference < 0 ? 'text-danger' : 'text-success' }}">{{ (float) $i->difference }}</td>
            <td class="num">{{ number_format($i->difference * $i->unit_cost, 2) }}</td></tr>
    @endforeach
    </tbody></table></div></div>
<div class="card"><div class="card-header">History</div><ul class="list-group list-group-flush">
    @foreach($history as $h)<li class="list-group-item small">{{ \Carbon\Carbon::parse($h->created_at)->format('d M H:i') }} — {{ $h->from_status ?? 'new' }} → <strong>{{ $h->to_status }}</strong>@if($h->remarks) · {{ $h->remarks }}@endif</li>@endforeach
</ul></div>
@endsection
