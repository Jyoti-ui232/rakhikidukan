@extends('layouts.admin')

@section('title', 'Activity log')

@section('content')
    <h1 class="h3 fw-bold mb-1">Activity log</h1>
    <p class="mb-4 text-secondary">Audit trail of admin actions.</p>

    <form method="GET" class="rkd-surface p-3 mb-4">
        <div class="row g-2 align-items-end">
            <div class="col-md-4">
                <label for="admin_id" class="form-label">Admin</label>
                <select id="admin_id" name="admin_id" class="form-select">
                    <option value="">All</option>
                    @foreach ($admins as $adminOption)
                        <option value="{{ $adminOption->id }}" @selected((string) request('admin_id') === (string) $adminOption->id)>{{ $adminOption->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="module" class="form-label">Module</label>
                <select id="module" name="module" class="form-select">
                    <option value="">All</option>
                    @foreach ($modules as $module)
                        <option value="{{ $module }}" @selected(request('module') === $module)>{{ $module }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label for="action" class="form-label">Action</label>
                <input id="action" name="action" type="text" class="form-control" value="{{ request('action') }}" placeholder="created, updated…">
            </div>
            <div class="col-md-2">
                <button class="btn btn-rkd-maroon w-100" type="submit">Filter</button>
            </div>
        </div>
    </form>

    <div class="rkd-surface p-3">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th>When</th>
                        <th>Admin</th>
                        <th>Action</th>
                        <th>Module</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td>{{ $log->created_at?->timezone(config('app.timezone'))?->format('d M Y H:i') }}</td>
                            <td>{{ $log->admin?->name ?? '—' }}</td>
                            <td class="fw-semibold">{{ $log->action }}</td>
                            <td>{{ $log->module ?: '—' }}</td>
                            <td class="small text-secondary">{{ $log->ip ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-secondary">No activity yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="mt-3">{{ $logs->links() }}</div>
    </div>
@endsection
