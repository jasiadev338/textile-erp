@extends('layouts.app')
@section('title', 'Stock transfers')
@section('content')
@if(auth()->user()->hasPermission('inventory.transfer'))<div class="mb-3 text-end"><a href="{{ route('inventory.transfers.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New transfer</a></div>@endif
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>Doc #</th><th>Date</th><th>From</th><th>To</th><th>Status</th></tr></thead>
    <tbody>@forelse($rows as $t)<tr><td>{{ $t->document_number }}</td><td>{{ $t->transaction_date->format('d M Y') }}</td><td>{{ $t->fromWarehouse->name }}</td><td>{{ $t->toWarehouse->name }}</td><td>@include('partials.status', ['status' => $t->status])</td></tr>
    @empty<tr><td colspan="5" class="text-center text-muted py-4">No transfers.</td></tr>@endforelse</tbody>
</table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
