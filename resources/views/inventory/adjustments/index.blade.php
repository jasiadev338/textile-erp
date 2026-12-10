@extends('layouts.app')
@section('title', 'Stock adjustments')
@section('content')
@if(auth()->user()->hasPermission('inventory.adjust'))<div class="mb-3 text-end"><a href="{{ route('inventory.adjustments.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New count / adjustment</a></div>@endif
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Doc #</th><th>Date</th><th>Warehouse</th><th>Reason</th><th>Status</th></tr></thead>
    <tbody>@forelse($rows as $a)<tr><td><a href="{{ route('inventory.adjustments.show', $a) }}">{{ $a->document_number }}</a></td><td>{{ $a->transaction_date->format('d M Y') }}</td><td>{{ $a->warehouse->name }}</td><td>{{ $a->reason }}</td><td>@include('partials.status', ['status' => $a->status])</td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4">No adjustments.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
