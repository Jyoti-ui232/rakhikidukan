<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreAdminRequest;
use App\Http\Requests\Admin\UpdateAdminRequest;
use App\Models\Admin;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class AdminUserController extends Controller
{
    public function index(Request $request): View
    {
        $admins = Admin::query()
            ->with('roles')
            ->when($request->string('q')->trim()->isNotEmpty(), function ($query) use ($request): void {
                $term = '%'.$request->string('q')->trim().'%';
                $query->where(function ($inner) use ($term): void {
                    $inner->where('name', 'like', $term)
                        ->orWhere('email', 'like', $term);
                });
            })
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.admins.index', compact('admins'));
    }

    public function create(): View
    {
        return view('admin.admins.create', [
            'roles' => Role::query()->where('guard_name', 'admin')->orderBy('name')->get(),
        ]);
    }

    public function store(StoreAdminRequest $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $roles = $request->roleNames();
        unset($data['roles']);

        $admin = Admin::query()->create($data);
        $admin->syncRoles($roles);

        $logger->log('created', 'admins', $admin, [
            'email' => $admin->email,
            'roles' => $roles,
        ]);

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Admin user created.');
    }

    public function edit(Admin $admin): View
    {
        $admin->load('roles');

        return view('admin.admins.edit', [
            'adminUser' => $admin,
            'roles' => Role::query()->where('guard_name', 'admin')->orderBy('name')->get(),
        ]);
    }

    public function update(UpdateAdminRequest $request, Admin $admin, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        $roles = $request->roleNames();
        unset($data['roles']);

        if (empty($data['password'])) {
            unset($data['password']);
        }

        $admin->fill($data)->save();
        $admin->syncRoles($roles);

        $logger->log('updated', 'admins', $admin, [
            'email' => $admin->email,
            'roles' => $roles,
            'status' => $admin->status,
        ]);

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Admin user updated.');
    }

    public function destroy(Request $request, Admin $admin, ActivityLogger $logger): RedirectResponse
    {
        if ($request->user('admin')?->is($admin)) {
            return back()->withErrors(['admin' => 'You cannot delete your own admin account.']);
        }

        $snapshot = ['email' => $admin->email, 'name' => $admin->name];
        $admin->delete();

        $logger->log('deleted', 'admins', null, $snapshot);

        return redirect()
            ->route('admin.admins.index')
            ->with('status', 'Admin user deleted.');
    }
}
