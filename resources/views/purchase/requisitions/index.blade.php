@extends('layouts.app')
@section('title', 'Purchase requisitions')
@section('content')
@if(auth()->user()->hasPermission('purchase.create'))
    <div class="mb-3 text-end"><a href="{{ route('requisitions.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New requisition</a></div>
@endif
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>PR #</th><th>Date</th><th>Factory</th><th>Required by</th><th>Status</th></tr></thead>
    <tbody>
    @forelse($rows as $r)
        <tr><td><a href="{{ route('requisitions.show', $r) }}">{{ $r->document_number }}</a></td>
            <td>{{ $r->transaction_date->format('d M Y') }}</td><td>{{ $r->factory->name }}</td>
            <td>{{ optional($r->required_date)->format('d M Y') ?? '—' }}</td>
            <td>@include('partials.status', ['status' => $r->status])</td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">No requisitions.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
