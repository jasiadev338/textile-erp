@extends('layouts.app')
@section('title', 'Audit trail')
@section('content')
<form class="d-flex gap-2 mb-3" method="get">
    <select name="table" class="form-select" style="max-width:260px" onchange="this.form.submit()">
        <option value="">All tables</option>
        @foreach($tables as $t)<option @selected(request('table') === $t)>{{ $t }}</option>@endforeach
    </select>
</form>
<div class="card"><div class="table-responsive"><table class="table table-sm mb-0 align-top">
    <thead><tr><th>When</th><th>User</th><th>Event</th><th>Table</th><th>#</th><th>Before</th><th>After</th></tr></thead>
    <tbody>
    @foreach($rows as $r)
        <tr><td class="text-nowrap">{{ \Carbon\Carbon::parse($r->created_at)->format('d M Y H:i:s') }}</td><td>{{ $r->user_name ?? 'system' }}</td>
            <td><span class="badge text-bg-{{ $r->event === 'deleted' ? 'danger' : ($r->event === 'created' ? 'success' : 'info') }}">{{ $r->event }}</span></td>
            <td>{{ $r->table_name }}</td><td>{{ $r->record_id }}</td>
            <td><code class="small">{{ \Illuminate\Support\Str::limit($r->old_values, 120) }}</code></td>
            <td><code class="small">{{ \Illuminate\Support\Str::limit($r->new_values, 120) }}</code></td></tr>
    @endforeach
    </tbody></table></div></div>
<div class="mt-3">{{ $rows->links() }}</div>
@endsection
