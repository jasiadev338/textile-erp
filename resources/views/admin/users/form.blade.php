@extends('layouts.app')
@section('title', $user->exists ? 'Edit user' : 'New user')
@section('content')
<form method="post" action="{{ $user->exists ? route('admin.users.update', $user) : route('admin.users.store') }}" class="card" style="max-width:820px">
    @csrf
    @if($user->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        <div class="col-md-6"><label class="form-label">Name</label><input name="name" class="form-control" required value="{{ old('name', $user->name) }}"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required value="{{ old('email', $user->email) }}"></div>
        <div class="col-md-6"><label class="form-label">Password @if($user->exists)<span class="text-muted small">(leave blank to keep)</span>@endif</label>
            <input type="password" name="password" class="form-control" minlength="8" @if(! $user->exists) required @endif autocomplete="new-password"></div>
        <div class="col-md-6"><label class="form-label">Status</label>
            <select name="status" class="form-select"><option value="active" @selected(old('status', $user->status) === 'active')>Active</option><option value="inactive" @selected(old('status', $user->status) === 'inactive')>Inactive</option></select></div>
        <div class="col-md-6"><label class="form-label">Roles</label>
            @foreach($roles as $r)
                <div class="form-check"><input class="form-check-input" type="checkbox" name="roles[]" value="{{ $r->id }}" id="r{{ $r->id }}" @checked(in_array($r->id, old('roles', $userRoleIds)))>
                    <label class="form-check-label" for="r{{ $r->id }}">{{ $r->name }}</label></div>
            @endforeach</div>
        <div class="col-md-6"><label class="form-label">Restrict to factories <span class="text-muted small">(none ticked = all)</span></label>
            @foreach($factories as $f)
                <div class="form-check"><input class="form-check-input" type="checkbox" name="factories[]" value="{{ $f->id }}" id="f{{ $f->id }}" @checked(in_array($f->id, old('factories', $userFactoryIds)))>
                    <label class="form-check-label" for="f{{ $f->id }}">{{ $f->name }}</label></div>
            @endforeach</div>
    </div>
    <div class="card-footer d-flex gap-2"><button class="btn btn-primary">Save</button><a class="btn btn-outline-secondary" href="{{ route('admin.users') }}">Cancel</a></div>
</form>
@endsection
