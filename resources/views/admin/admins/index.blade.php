@extends('layouts.admin')

@section('title', 'Admin users')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Admin users</h1>
            <p class="mb-0 text-secondary">Manage staff accounts and Spatie roles.</p>
        </div>
        @can('admins.create')
            <a href="{{ route('admin.admins.create') }}" class="btn btn-rkd-maroon">Add admin</a>
        @endcan
    </div>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-6">
                <label for="q" class="form-label">Search</label>
                <input id="q" name="q" type="search" value="{{ request('q') }}" class="form-control" placeholder="Name or email">
            </div>
            <div class="col-md-3">
                <label for="status" class="form-label">Status</label>
                <select id="status" name="status" class="form-select">
                    <option value="">All</option>
                    <option value="active" @selected(request('status') === 'active')>Active</option>
                    <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                </select>
            </div>
            <div class="col-md-3">
                <button class="btn btn-rkd-maroon w-100" type="submit">Filter</button>
            </div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Roles</th>
                        <th>Status</th>
                        <th>Last login</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($admins as $adminUser)
                        <tr>
                            <td class="fw-semibold">{{ $adminUser->name }}</td>
                            <td>{{ $adminUser->email }}</td>
                            <td>{{ $adminUser->getRoleNames()->join(', ') ?: '—' }}</td>
                            <td><span class="badge {{ $adminUser->status === 'active' ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $adminUser->status }}</span></td>
                            <td>{{ optional($adminUser->last_login_at)->timezone(config('app.timezone'))?->format('d M Y H:i') ?: '—' }}</td>
                            <td class="text-end">
                                @can('admins.update')
                                    <a href="{{ route('admin.admins.edit', $adminUser) }}" class="btn btn-sm btn-outline-secondary">Edit</a>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-secondary">No admin users found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $admins->links() }}</div>
    </div>
@endsection
