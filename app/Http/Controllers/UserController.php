<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        [$school] = DashboardController::context($request);
        $query = User::query()->with('roles')
            ->when($school, fn ($q) => $q->where('school_id', $school->id))
            ->when($request->input('q'), fn ($q, $v) => $q->where(function ($qq) use ($v) {
                $qq->where('name', 'like', "%{$v}%")->orWhere('email', 'like', "%{$v}%");
            }))
            ->when($request->input('role'), fn ($q, $v) => $q->whereHas('roles', fn ($r) => $r->where('name', $v)))
            ->when($request->input('status'), fn ($q, $v) => $q->where('status', $v))
            ->orderBy('name');

        return view('users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'roles' => Role::orderBy('level', 'desc')->get(),
        ]);
    }

    public function create(Request $request)
    {
        [$school] = DashboardController::context($request);

        return view('users.form', [
            'user' => new User(['school_id' => $school?->id, 'status' => 'active']),
            'roles' => Role::orderBy('level', 'desc')->get(),
            'selectedRoles' => [],
        ]);
    }

    public function store(Request $request)
    {
        [$school] = DashboardController::context($request);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['required', PasswordRule::min(8)->mixedCase()->numbers()],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $user = User::create([
            'school_id' => $school?->id,
            'organization_id' => $school?->organization_id,
            'campus_id' => $school?->campuses()->where('is_main', true)->first()?->id,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'password' => Hash::make($validated['password']),
            'status' => $validated['status'],
            'email_verified_at' => now(),
        ]);
        $user->syncRoles($this->assignableRoles($validated['roles'] ?? []));
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.create', 'module' => 'users',
            'record_type' => User::class, 'record_id' => $user->id,
            'new_values' => ['email' => $user->email, 'roles' => $user->roles->pluck('name')->all()], 'ip_address' => $request->ip()]);

        return redirect()->route('users.index')->with('success', 'User created.');
    }

    public function edit(User $user)
    {
        $this->ensureSchoolScope($user);
        $this->ensureManageable($user);

        return view('users.form', [
            'user' => $user,
            'roles' => Role::orderBy('level', 'desc')->get(),
            'selectedRoles' => $user->roles->pluck('id')->all(),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureSchoolScope($user);
        $this->ensureManageable($user);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'password' => ['nullable', PasswordRule::min(8)->mixedCase()->numbers()],
            'status' => ['required', Rule::in(['active', 'inactive', 'suspended'])],
            'roles' => ['nullable', 'array'],
            'roles.*' => ['exists:roles,id'],
        ]);

        $oldRoles = $user->roles->pluck('name')->all();
        $oldStatus = $user->status;
        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'] ?? null,
            'status' => $validated['status'],
            'password' => ! empty($validated['password']) ? Hash::make($validated['password']) : $user->password,
        ]);
        $user->syncRoles($this->assignableRoles($validated['roles'] ?? []));
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.roles.update', 'module' => 'users',
            'record_type' => User::class, 'record_id' => $user->id,
            'old_values' => ['roles' => $oldRoles, 'status' => $oldStatus],
            'new_values' => ['roles' => $user->fresh()->roles->pluck('name')->all(), 'status' => $user->status],
            'ip_address' => $request->ip()]);

        return redirect()->route('users.index')->with('success', 'User updated.');
    }

    public function toggleStatus(Request $request, User $user)
    {
        $this->ensureSchoolScope($user);
        $this->ensureManageable($user);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['status' => 'You cannot deactivate your own account.']);
        }
        $oldStatus = $user->status;
        $user->update(['status' => $user->status === 'active' ? 'inactive' : 'active']);
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.status.update', 'module' => 'users',
            'record_type' => User::class, 'record_id' => $user->id,
            'old_values' => ['status' => $oldStatus], 'new_values' => ['status' => $user->status], 'ip_address' => $request->ip()]);

        return back()->with('success', 'User status updated to '.$user->status.'.');
    }

    public function destroy(Request $request, User $user)
    {
        $this->ensureSchoolScope($user);
        $this->ensureManageable($user);
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'You cannot delete your own account.']);
        }
        AuditLog::create(['user_id' => $request->user()->id, 'action' => 'user.delete', 'module' => 'users',
            'record_type' => User::class, 'record_id' => $user->id,
            'old_values' => ['email' => $user->email, 'roles' => $user->roles->pluck('name')->all()], 'ip_address' => $request->ip()]);
        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deactivated (soft-deleted).');
    }

    /**
     * A user may only manage accounts whose highest role level does not
     * exceed their own — a School Admin cannot edit a Super Admin, and
     * nobody can grant a role above their own level (privilege escalation).
     */
    protected function ensureManageable(User $target): void
    {
        $actorLevel = $this->actorMaxRoleLevel();
        $targetLevel = (int) ($target->roles()->max('level') ?? 0);
        abort_if($targetLevel > $actorLevel, 403, 'You cannot manage a user with a higher role than yours.');
    }

    /** Roles the actor may assign: only roles at or below their own level. */
    protected function assignableRoles(array $roleIds): \Illuminate\Database\Eloquent\Collection
    {
        $max = $this->actorMaxRoleLevel();

        return Role::whereIn('id', $roleIds)->where('level', '<=', $max)->get();
    }
}
