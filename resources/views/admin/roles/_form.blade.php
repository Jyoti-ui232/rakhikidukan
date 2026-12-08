<div class="mb-4">
    <label for="name" class="form-label">Name</label>
    <input id="name" name="name" class="form-control" required maxlength="80" value="{{ old('name', $role->name ?? '') }}" @if(isset($role) && $role->name === 'Super Admin') readonly @endif>
</div>

@foreach ($grouped as $module => $permissions)
    <fieldset class="mb-3">
        <legend class="h6 fw-bold text-capitalize">{{ str_replace('_', ' ', $module) }}</legend>
        <div class="row g-2">
            @foreach ($permissions as $permission)
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="permissions[]" id="perm_{{ $permission->id }}" value="{{ $permission->name }}" @checked(in_array($permission->name, $selected, true))>
                        <label class="form-check-label" for="perm_{{ $permission->id }}">{{ $permission->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </fieldset>
@endforeach
