@extends('layouts.app')
@section('title', $cfg['title'])
@section('content')
<div class="d-flex justify-content-between mb-3">
    <form class="d-flex gap-2" method="get">
        <input name="q" value="{{ request('q') }}" class="form-control" placeholder="Search…">
        <button class="btn btn-outline-secondary">Search</button>
    </form>
    <a href="{{ route('masters.create', $entity) }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New</a>
</div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr>@foreach($cfg['columns'] as $label)<th>{{ $label }}</th>@endforeach<th style="width:120px"></th></tr></thead>
    <tbody>
    @forelse($rows as $row)
        <tr>
            @foreach($cfg['columns'] as $field => $label)
                <td>
                    @if(in_array($field, ['status']))
                        @include('partials.status', ['status' => $row->$field])
                    @elseif($field === 'product_type')
                        {{ \App\Models\Product::TYPES[$row->$field] ?? $row->$field }}
                    @else
                        {{ $row->$field }}
                    @endif
                </td>
            @endforeach
            <td class="text-end text-nowrap">
                <a href="{{ route('masters.edit', [$entity, $row->id]) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                <form method="post" action="{{ route('masters.destroy', [$entity, $row->id]) }}" class="d-inline" onsubmit="return confirm('Delete this record?')">
                    @csrf @method('DELETE')
                    <button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                </form>
            </td>
        </tr>
    @empty
        <tr><td colspan="{{ count($cfg['columns']) + 1 }}" class="text-muted text-center py-4">Nothing here yet.</td></tr>
    @endforelse
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
