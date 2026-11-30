<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('level', 'desc')->get();

        return view('roles.index', ['roles' => $roles]);
    }

    public function create()
    {
        return view('roles.form', [
            'role' => new Role(),
            'permissions' => Permission::orderBy('module')->orderBy('action')->get()->groupBy('module'),
            'selectedPermissions' => [],
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')],
            'description' => ['nullable', 'string', 'max:1000'],
            'level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        abort_if(($validated['level'] ?? 10) > $this->actorMaxRoleLevel(), 403, 'Role level cannot exceed your own.');
        $role = Role::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'guard_name' => 'web',
            'description' => $validated['description'] ?? null,
            'is_system' => false,
            'level' => $validated['level'] ?? 10,
        ]);
        $role->syncPermissions($this->grantablePermissions($validated['permissions'] ?? []));
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'role.create', 'module' => 'roles',
            'record_type' => Role::class, 'record_id' => $role->id,
            'new_values' => ['name' => $role->name, 'level' => $role->level, 'permissions' => $role->permissions->pluck('name')->all()],
            'ip_address' => $request->ip()]);

        return redirect()->route('roles.index')->with('success', 'Role created.');
    }

    public function edit(Role $role)
    {
        return view('roles.form', [
            'role' => $role,
            'permissions' => Permission::orderBy('module')->orderBy('action')->get()->groupBy('module'),
            'selectedPermissions' => $role->permissions->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->is_system && ! $request->user()->hasRoleName('Super Admin'), 403, 'System roles can only be edited by a Super Admin.');
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique('roles', 'name')->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'level' => ['nullable', 'integer', 'min:0', 'max:100'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        abort_if(($validated['level'] ?? $role->level) > $this->actorMaxRoleLevel(), 403, 'Role level cannot exceed your own.');
        $oldPermissions = $role->permissions->pluck('name')->all();
        $oldValues = ['name' => $role->name, 'level' => $role->level, 'permissions' => $oldPermissions];
        $role->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'level' => $validated['level'] ?? $role->level,
        ]);
        $role->syncPermissions(Permission::whereIn('id', $validated['permissions'] ?? [])->get());
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'role.permissions.update', 'module' => 'roles',
            'record_type' => Role::class, 'record_id' => $role->id,
            'old_values' => $oldValues,
            'new_values' => ['name' => $role->name, 'level' => $role->level, 'permissions' => $role->fresh()->permissions->pluck('name')->all()],
            'ip_address' => $request->ip()]);

        return redirect()->route('roles.index')->with('success', 'Role updated.');
    }

    public function destroy(Role $role)
    {
        if ($role->is_system) {
            return back()->withErrors(['role' => 'System roles cannot be deleted.']);
        }
        if ($role->users()->count() > 0) {
            return back()->withErrors(['role' => 'This role is assigned to users. Remove the assignments first.']);
        }
        AuditLog::create(['user_id' => request()->user()->id, 'action' => 'role.delete', 'module' => 'roles',
            'record_type' => Role::class, 'record_id' => $role->id,
            'old_values' => ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()],
            'ip_address' => request()->ip()]);
        $role->delete();

        return redirect()->route('roles.index')->with('success', 'Role deleted.');
    }

    /**
     * Permissions the actor may grant: only permissions they hold themselves,
     * unless they are Super Admin. Prevents a lower admin minting a role
     * with permissions they do not have.
     */
    protected function grantablePermissions(array $permissionIds): \Illuminate\Database\Eloquent\Collection
    {
        $perms = Permission::whereIn('id', $permissionIds)->get();
        if (auth()->user()?->hasRoleName('Super Admin')) {
            return $perms;
        }
        $mine = auth()->user()?->getAllPermissions()->pluck('id')->all() ?? [];

        return $perms->whereIn('id', $mine);
    }
}
