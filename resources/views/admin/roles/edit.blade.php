@extends('layouts.app')
@section('title', 'Permissions · ' . $role->name)
@section('content')
<form method="post" action="{{ route('admin.roles.update', $role) }}">
    @csrf @method('PUT')
    <div class="row g-3 mb-3">
        @foreach($permissions as $module => $perms)
            <div class="col-md-4"><div class="card h-100">
                <div class="card-header text-capitalize">{{ $module }}</div>
                <div class="card-body">
                    @foreach($perms as $p)
                        <div class="form-check"><input class="form-check-input" type="checkbox" name="permissions[]" value="{{ $p->id }}" id="p{{ $p->id }}" @checked(in_array($p->id, $granted))>
                            <label class="form-check-label" for="p{{ $p->id }}">{{ str_replace('_', ' ', $p->action) }}</label></div>
                    @endforeach
                </div></div></div>
        @endforeach
    </div>
    <button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="{{ route('admin.roles') }}">Back</a>
</form>
@endsection
