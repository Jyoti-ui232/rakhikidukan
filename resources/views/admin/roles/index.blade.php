@extends('layouts.admin')

@section('title', 'Roles')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Roles</h1>
            <p class="mb-0 text-secondary">Permissions for the admin guard. Super Admin keeps access to this screen.</p>
        </div>
        @can('roles.create')
            <a href="{{ route('admin.roles.create') }}" class="btn btn-rkd-maroon btn-sm">New role</a>
        @endcan
    </div>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Role</th>
                        <th class="text-end">Admins</th>
                        <th class="text-end">Permissions</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($roles as $role)
                        <tr>
                            <td class="fw-semibold">{{ $role->name }}</td>
                            <td class="text-end">{{ $adminCounts[$role->name] ?? 0 }}</td>
                            <td class="text-end">{{ $role->permissions->count() }}</td>
                            <td class="text-end">
                                @can('roles.update')
                                    <a href="{{ route('admin.roles.edit', $role) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endsection
