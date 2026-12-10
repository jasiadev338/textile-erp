@extends('layouts.app')
@section('title', 'Receive goods · ' . $po->document_number)
@section('content')
<form method="post" action="{{ route('purchase-orders.receive.store', $po) }}">
    @csrf
    <div class="card mb-3"><div class="card-body row g-3">
        <div class="col-md-3"><label class="form-label">Supplier</label><div class="form-control-plaintext">{{ $po->supplier->supplier_name }}</div></div>
        <div class="col-md-3"><label class="form-label">Warehouse</label><div class="form-control-plaintext">{{ $po->warehouse->name }}</div></div>
        <div class="col-md-3"><label class="form-label">Receipt date</label>
            <input type="date" name="transaction_date" class="form-control" required value="{{ old('transaction_date', now()->toDateString()) }}"></div>
        <div class="col-md-3"><label class="form-label">Supplier challan no.</label>
            <input name="supplier_challan_no" class="form-control" value="{{ old('supplier_challan_no') }}"></div>
        <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" rows="2" class="form-control">{{ old('remarks') }}</textarea></div>
    </div></div>

    <div class="card mb-3">
        <div class="card-header">Quantities received <span class="text-muted small">— leave a line at 0 if nothing arrived. Rejected quantity does not enter stock.</span></div>
        <div class="table-responsive"><table class="table mb-0 align-middle">
            <thead><tr><th>Product</th><th class="num">Ordered</th><th class="num">Already received</th><th class="num">Remaining</th>
                <th style="width:130px">Received now</th><th style="width:130px">Of which rejected</th><th style="width:170px">Supplier lot / batch</th></tr></thead>
            <tbody>
            @foreach($po->items as $n => $i)
                <tr>
                    <td>{{ $i->product->sku }} — {{ $i->product->name }} <span class="text-muted">({{ $i->unit->abbreviation }})</span>
                        <input type="hidden" name="lines[{{ $n }}][purchase_order_item_id]" value="{{ $i->id }}"></td>
                    <td class="num">{{ (float) $i->quantity }}</td><td class="num">{{ (float) $i->received_quantity }}</td><td class="num">{{ $i->remaining }}</td>
                    <td><input type="number" step="any" min="0" name="lines[{{ $n }}][received_quantity]" class="form-control form-control-sm num" value="{{ old("lines.$n.received_quantity", 0) }}"></td>
                    <td><input type="number" step="any" min="0" name="lines[{{ $n }}][rejected_quantity]" class="form-control form-control-sm num" value="{{ old("lines.$n.rejected_quantity", 0) }}"></td>
                    <td><input name="lines[{{ $n }}][batch_number]" class="form-control form-control-sm" placeholder="auto" value="{{ old("lines.$n.batch_number") }}"></td>
                </tr>
            @endforeach
            </tbody></table></div>
    </div>
    <button class="btn btn-success">Post goods receipt</button>
    <a href="{{ route('purchase-orders.show', $po) }}" class="btn btn-outline-secondary">Cancel</a>
</form>
@endsection
