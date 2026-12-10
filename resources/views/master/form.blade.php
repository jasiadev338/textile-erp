@extends('layouts.app')
@section('title', ($row->exists ? 'Edit ' : 'New ') . $cfg['title'])
@section('content')
<form method="post" action="{{ $row->exists ? route('masters.update', [$entity, $row->id]) : route('masters.store', $entity) }}" class="card" style="max-width:820px">
    @csrf
    @if($row->exists) @method('PUT') @endif
    <div class="card-body row g-3">
        @foreach($cfg['fields'] as $f)
            @php([$name, $label, $type] = $f)
            @php($val = old($name, $row->$name))
            <div class="{{ in_array($type, ['textarea']) ? 'col-12' : 'col-md-6' }}">
                @if($type === 'checkbox')
                    <div class="form-check mt-4">
                        <input type="hidden" name="{{ $name }}" value="0">
                        <input class="form-check-input" type="checkbox" name="{{ $name }}" value="1" id="f_{{ $name }}" @checked($val)>
                        <label class="form-check-label" for="f_{{ $name }}">{{ $label }}</label>
                    </div>
                @else
                    <label class="form-label">{{ $label }}</label>
                    @if($type === 'select')
                        <select name="{{ $name }}" class="form-select @error($name) is-invalid @enderror">
                            <option value="">—</option>
                            @foreach($options[$name] ?? [] as $k => $v)
                                <option value="{{ $k }}" @selected((string) $val === (string) $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    @elseif($type === 'textarea')
                        <textarea name="{{ $name }}" rows="3" class="form-control">{{ $val }}</textarea>
                    @else
                        <input type="{{ $type === 'number' ? 'number' : 'text' }}" @if($type === 'number') step="any" @endif
                               name="{{ $name }}" value="{{ $val }}" class="form-control @error($name) is-invalid @enderror">
                    @endif
                    @error($name)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                @endif
            </div>
        @endforeach
    </div>
    <div class="card-footer d-flex gap-2">
        <button class="btn btn-primary">Save</button>
        <a href="{{ route('masters.index', $entity) }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
