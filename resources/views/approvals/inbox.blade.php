@extends('layouts.app')
@section('title', 'Approvals waiting for you')
@section('content')
@forelse($items as $row)
    @php($i = $row['instance'])
    @php($doc = $row['document'])
    <div class="card mb-3"><div class="card-body">
        <div class="d-flex justify-content-between">
            <div>
                <span class="badge text-bg-secondary">{{ str_replace('_', ' ', $i->document_type) }}</span>
                <strong class="ms-2">{{ $doc->document_number ?? '#'.$i->document_id }}</strong>
                <div class="text-muted small mt-1">Submitted by {{ $row['submitter']->name ?? '—' }} · {{ $i->created_at->diffForHumans() }}
                    @if((float) $i->amount > 0) · amount {{ number_format($i->amount, 2) }}@endif
                    @if($step = $i->currentStep()) · step: {{ $step->name }}@endif</div>
            </div>
            <div>
                @if($i->document_type === 'purchase_order')<a class="btn btn-sm btn-outline-secondary" href="{{ route('purchase-orders.show', $doc) }}">Open</a>
                @elseif($i->document_type === 'purchase_requisition')<a class="btn btn-sm btn-outline-secondary" href="{{ route('requisitions.show', $doc) }}">Open</a>
                @elseif($i->document_type === 'stock_adjustment')<a class="btn btn-sm btn-outline-secondary" href="{{ route('inventory.adjustments.show', $doc) }}">Open</a>@endif
            </div>
        </div>
        <form method="post" class="row g-2 mt-2">
            @csrf
            <div class="col-md-6"><input name="remarks" class="form-control form-control-sm" placeholder="Remarks (required to reject or return)"></div>
            <div class="col-md-6 d-flex gap-2">
                <button formaction="{{ route('approvals.approve', $i) }}" class="btn btn-sm btn-success">Approve</button>
                <button formaction="{{ route('approvals.return', $i) }}" class="btn btn-sm btn-warning">Return for correction</button>
                <button formaction="{{ route('approvals.reject', $i) }}" class="btn btn-sm btn-danger">Reject</button>
            </div>
        </form>
    </div></div>
@empty
    <div class="alert alert-light border">Nothing is waiting for your approval.</div>
@endforelse
@endsection
