@extends('layouts.app')
@section('title', 'Batch ' . $batch->batch_number)
@section('content')
@php
    // recursive renderer for the ancestry tree
    $render = function (array $nodes) use (&$render) {
        if (! $nodes) return '';
        $html = '<ul>';
        foreach ($nodes as $n) {
            $b = $n['batch'];
            $html .= '<li><a href="' . e(route('inventory.trace', $b->id)) . '">' . e($b->batch_number) . '</a> <span class="text-muted">(product #' . $b->product_id . ', used ' . (float) $b->pivot->quantity_used . ')</span>' . $render($n['parents']) . '</li>';
        }
        return $html . '</ul>';
    };
@endphp
<div class="card mb-3"><div class="card-body">
    <strong>{{ $batch->product->sku }} — {{ $batch->product->name }}</strong> · batch <code>{{ $batch->batch_number }}</code> ·
    @include('partials.status', ['status' => $batch->quality_status])
</div></div>
<div class="row g-3">
    <div class="col-md-6"><div class="card h-100"><div class="card-header">Made from (upstream)</div><div class="card-body">
        {!! $render($ancestry) ?: '<span class="text-muted">Original receipt — no parent batches.</span>' !!}
    </div></div></div>
    <div class="col-md-6"><div class="card h-100"><div class="card-header">Used in (downstream)</div><div class="card-body">
        @forelse($children as $c)<div><a href="{{ route('inventory.trace', $c->id) }}">{{ $c->batch_number }}</a> <span class="text-muted">({{ (float) $c->pivot->quantity_used }} used)</span></div>
        @empty <span class="text-muted">Not consumed into another batch.</span>@endforelse
    </div></div></div>
</div>
<div class="card mt-3"><div class="card-header">Movements</div><div class="table-responsive"><table class="table table-sm mb-0">
    <thead><tr><th>Date</th><th>Doc #</th><th>Type</th><th>Warehouse</th><th class="num">In</th><th class="num">Out</th></tr></thead>
    <tbody>@foreach($moves as $m)<tr><td>{{ $m->transaction_date->format('d M Y') }}</td><td>{{ $m->transaction_number }}</td><td>{{ $m->transaction_type }}</td><td>{{ $m->warehouse->name }}</td><td class="num">{{ (float) $m->quantity_in ?: '' }}</td><td class="num">{{ (float) $m->quantity_out ?: '' }}</td></tr>@endforeach</tbody>
</table></div></div>
@endsection
