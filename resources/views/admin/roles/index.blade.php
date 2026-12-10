@extends('layouts.app')
@section('title', 'Roles & permissions')
@section('content')
<div class="card"><table class="table table-hover mb-0">
    <thead><tr><th>Role</th><th>Users</th><th>Permissions</th><th></th></tr></thead>
    <tbody>@foreach($roles as $r)<tr><td>{{ $r->name }}</td><td>{{ $r->users_count }}</td><td>{{ $r->permissions_count }}</td>
        <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.roles.edit', $r) }}">Edit permissions</a></td></tr>@endforeach</tbody>
</table></div>
@endsection
