<?php

namespace App\Http\Controllers\Admin;

use App\Support\Permissions;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController
{
    public function index()
    {
        return view('admin.roles.index', [
            'roles' => Role::withCount('users')->with('permissions')->orderBy('name')->get(),
            'groups' => Permissions::grouped(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($this->permissionNames($request));

        return back()->with('success', __('admin.role_created'));
    }

    public function update(Request $request, Role $role)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')->ignore($role->id)],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        if ($role->name === 'Manager') {
            return back()->with('warning', __('admin.manager_role_locked'));
        }

        $role->update(['name' => $data['name']]);
        $role->syncPermissions($request->input('permissions', []));

        return back()->with('success', __('admin.role_updated'));
    }

    public function destroy(Role $role)
    {
        if ($role->name === 'Manager') {
            return back()->with('warning', __('admin.manager_role_locked'));
        }

        if ($role->users()->exists()) {
            return back()->with('warning', __('admin.role_in_use'));
        }

        $role->delete();

        return back()->with('success', __('admin.role_deleted'));
    }

    protected function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:60', Rule::unique('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);
    }

    protected function permissionNames(Request $request): array
    {
        $names = $request->input('permissions', []);

        // Always guarantee each permission exists so a fresh install works.
        foreach (Permissions::names() as $name) {
            Permission::findOrCreate($name, 'web');
        }

        return collect($names)->map(fn ($name) => Str::lower($name))->all();
    }
}
