@php
    $selectedRoles = old('roles', $adminUser?->roles?->pluck('name')->all() ?? []);
@endphp

<div class="row g-3 mb-3">
    <div class="col-md-6">
        <label for="name" class="form-label">Name</label>
        <input id="name" name="name" type="text" class="form-control" value="{{ old('name', $adminUser?->name) }}" required>
    </div>
    <div class="col-md-6">
        <label for="email" class="form-label">Email</label>
        <input id="email" name="email" type="email" class="form-control" value="{{ old('email', $adminUser?->email) }}" required>
    </div>
    <div class="col-md-6">
        <label for="password" class="form-label">Password @if($adminUser)<span class="text-secondary">(leave blank to keep)</span>@endif</label>
        <input id="password" name="password" type="password" class="form-control" @unless($adminUser) required @endunless autocomplete="new-password">
    </div>
    <div class="col-md-6">
        <label for="password_confirmation" class="form-label">Confirm password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" class="form-control" @unless($adminUser) required @endunless autocomplete="new-password">
    </div>
    <div class="col-md-6">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" class="form-select" required>
            <option value="active" @selected(old('status', $adminUser?->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $adminUser?->status) === 'inactive')>Inactive</option>
        </select>
    </div>
    <div class="col-12">
        <label class="form-label d-block">Roles</label>
        <div class="row g-2">
            @foreach ($roles as $role)
                <div class="col-md-4">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="roles[]" id="role_{{ $role->id }}" value="{{ $role->name }}" @checked(in_array($role->name, $selectedRoles, true))>
                        <label class="form-check-label" for="role_{{ $role->id }}">{{ $role->name }}</label>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</div>
