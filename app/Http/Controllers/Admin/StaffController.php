<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserType;
use App\Http\Requests\StaffRequest;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class StaffController
{
    public function index()
    {
        return view('admin.staff.index', [
            'staff' => User::staff()->with('roles')->latest()->paginate(config('store.admin_per_page')),
        ]);
    }

    public function create()
    {
        return view('admin.staff.form', [
            'staff' => new User(['status' => 'active', 'type' => UserType::Staff->value]),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function store(StaffRequest $request)
    {
        $data = $request->validated();

        $staff = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => Hash::make($data['password']),
            'type' => UserType::Staff->value,
            'status' => $data['status'],
            'must_change_password' => $request->boolean('must_change_password'),
        ]);

        $staff->syncRoles([$data['role']]);

        \App\Models\ActivityLog::record('staff.created', __('admin.staff_created', ['name' => $staff->name]), $staff);

        return redirect()->route('admin.staff.index')->with('success', __('admin.staff_created', ['name' => $staff->name]));
    }

    public function edit(User $user)
    {
        abort_unless($user->isStaff(), 404);

        return view('admin.staff.form', [
            'staff' => $user->load('roles'),
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function update(StaffRequest $request, User $user)
    {
        abort_unless($user->isStaff(), 404);

        $data = $request->validated();

        $user->update([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'status' => $data['status'],
            'must_change_password' => $request->boolean('must_change_password'),
        ]);

        if (! empty($data['password'])) {
            $user->update(['password' => Hash::make($data['password'])]);
        }

        $user->syncRoles([$data['role']]);

        \App\Models\ActivityLog::record('staff.updated', __('admin.staff_updated', ['name' => $user->name]), $user);

        return redirect()->route('admin.staff.index')->with('success', __('admin.staff_updated', ['name' => $user->name]));
    }

    public function destroy(User $user)
    {
        abort_unless($user->isStaff(), 404);

        if ($user->id === auth()->id()) {
            return back()->with('warning', __('admin.cannot_delete_self'));
        }

        if ($user->hasRole('Manager') && User::role('Manager')->count() <= 1) {
            return back()->with('warning', __('admin.last_manager'));
        }

        $user->delete();

        return back()->with('success', __('admin.staff_deleted'));
    }
}
