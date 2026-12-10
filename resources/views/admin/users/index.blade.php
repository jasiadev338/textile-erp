@extends('layouts.app')
@section('title', 'Users')
@section('content')
<div class="mb-3 text-end"><a href="{{ route('admin.users.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> New user</a></div>
<div class="card"><div class="table-responsive"><table class="table table-hover mb-0 align-middle">
    <thead><tr><th>Name</th><th>Email</th><th>Roles</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach($users as $u)
        <tr><td>{{ $u->name }} @if($u->is_super_admin)<span class="badge text-bg-dark">super admin</span>@endif</td><td>{{ $u->email }}</td>
            <td>@foreach($u->roles as $r)<span class="badge text-bg-light border">{{ $r->name }}</span> @endforeach</td>
            <td>@include('partials.status', ['status' => $u->status])</td>
            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="{{ route('admin.users.edit', $u) }}">Edit</a></td></tr>
    @endforeach
    </tbody></table></div></div>
<div class="mt-3">{{ $users->links() }}</div>
@endsection
