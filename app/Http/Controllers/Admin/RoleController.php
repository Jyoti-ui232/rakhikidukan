<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use App\Services\Admin\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->where('guard_name', 'admin')
            ->with('permissions:id,name')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
            'adminCounts' => Admin::query()
                ->with('roles:id,name')
                ->get()
                ->flatMap(fn (Admin $admin) => $admin->roles->pluck('name'))
                ->countBy(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'grouped' => $this->groupedPermissions(),
            'selected' => old('permissions', []),
        ]);
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('roles', 'name')->where(fn ($query) => $query->where('guard_name', 'admin')),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        $role = Role::findOrCreate($data['name'], 'admin');
        $role->syncPermissions($this->permissionNames($request, $role));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $logger->log('created', 'roles', $role, ['name' => $role->name]);

        return redirect()->route('admin.roles.index')->with('status', 'Role created.');
    }

    public function edit(Role $role): View
    {
        $this->assertAdminRole($role);

        return view('admin.roles.edit', [
            'role' => $role,
            'grouped' => $this->groupedPermissions(),
            'selected' => old('permissions', $role->permissions->pluck('name')->all()),
        ]);
    }

    public function update(Request $request, Role $role, ActivityLogger $logger): RedirectResponse
    {
        $this->assertAdminRole($role);

        $data = $request->validate([
            'name' => [
                'required',
                'string',
                'max:80',
                Rule::unique('roles', 'name')->where(fn ($query) => $query->where('guard_name', 'admin'))->ignore($role->id),
            ],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string'],
        ]);

        if ($role->name !== 'Super Admin') {
            $role->name = $data['name'];
            $role->save();
        }

        $role->syncPermissions($this->permissionNames($request, $role));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $logger->log('updated', 'roles', $role, ['name' => $role->name]);

        return redirect()->route('admin.roles.index')->with('status', 'Role updated.');
    }

    private function assertAdminRole(Role $role): void
    {
        abort_unless($role->guard_name === 'admin', 404);
    }

    /**
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, Permission>>
     */
    private function groupedPermissions()
    {
        return Permission::query()
            ->where('guard_name', 'admin')
            ->orderBy('name')
            ->get()
            ->groupBy(fn (Permission $permission) => explode('.', $permission->name)[0]);
    }

    /**
     * @return list<string>
     */
    private function permissionNames(Request $request, Role $role): array
    {
        $requested = $request->input('permissions', []);
        $names = Permission::query()
            ->where('guard_name', 'admin')
            ->whereIn('name', is_array($requested) ? $requested : [])
            ->pluck('name');

        if ($role->name === 'Super Admin') {
            $names = $names->merge(['dashboard.view', 'roles.view', 'roles.update', 'admins.view'])->unique();
        }

        return $names->values()->all();
    }
};
