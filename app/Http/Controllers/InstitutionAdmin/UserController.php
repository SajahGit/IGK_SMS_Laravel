<?php

namespace App\Http\Controllers\InstitutionAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\InstitutionAdmin\StoreUserRequest;
use App\Http\Requests\InstitutionAdmin\UpdateUserRequest;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $search = $request->query('search') ?: $request->query('q');
        $roleFilter = $request->query('role');
        $branchFilter = $request->query('branch_id');
        $statusFilter = $request->query('status');

        $users = User::with(['roles', 'branch'])
            ->when($request->user()->isBranchAdmin() || ($request->user()->branch_id && ! $request->user()->isSuperAdmin() && ! $request->user()->isInstitutionAdmin()), fn ($query) => $query->where('branch_id', $request->user()->branch_id))
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query
                ->where('role', '!=', 'super-admin')
                ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'Super Admin')))
            ->when($search, function ($query, $s) {
                $query->where(function ($w) use ($s) {
                    $w->where('name', 'like', "%{$s}%")
                        ->orWhere('email', 'like', "%{$s}%")
                        ->orWhereHas('teacher', fn ($q) => $q->where('phone', 'like', "%{$s}%"))
                        ->orWhereHas('student', fn ($q) => $q->where('phone', 'like', "%{$s}%"))
                        ->orWhereHas('guardian', fn ($q) => $q->where('phone', 'like', "%{$s}%"));
                });
            })
            ->when($roleFilter, function ($query, $rf) {
                $query->where(function ($w) use ($rf) {
                    $w->where('role', $rf)
                        ->orWhere('role', strtolower($rf))
                        ->orWhereHas('roles', fn ($r) => $r->where('name', $rf)->orWhere('name', strtolower($rf)));
                });
            })
            ->when($branchFilter, fn ($query, $bid) => $query->where('branch_id', $bid))
            ->when($statusFilter !== null && $statusFilter !== '', function ($query) use ($statusFilter) {
                $query->where('is_active', (bool) $statusFilter);
            })
            ->orderByDesc('updated_at')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($query) => $query->where('name', '!=', 'Super Admin'))
            ->when($request->user()->assignableRoleNames() !== null, fn ($query) => $query->whereIn('name', $request->user()->assignableRoleNames()))
            ->orderBy('name')
            ->get();
        $branches = Branch::query()->where('is_active', true)->orderBy('name')->get();

        return view('InstitutionAdmin.InstitutionAdminUsersIndex', compact('users', 'roles', 'branches', 'search', 'roleFilter', 'branchFilter', 'statusFilter'));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        $roles = Role::query()
            ->when(! request()->user()->isSuperAdmin(), fn ($query) => $query->whereNotIn('name', ['Super Admin', 'Branch Admin']))
            ->when(request()->user()->assignableRoleNames() !== null, fn ($query) => $query->whereIn('name', request()->user()->assignableRoleNames()))
            ->orderBy('name')
            ->get();

        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('InstitutionAdmin.InstitutionAdminUsersCreate', compact('roles', 'branches'));
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $roleNames = $data['roles'];
        $primaryRole = $roleNames[0];

        $user = DB::transaction(function () use ($data, $roleNames, $primaryRole): User {
            $user = User::create([
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Hash::make($data['password']),
                'role' => $this->roleValue($primaryRole),
                'branch_id' => $data['branch_id'] ?? null,
                'is_active' => $data['is_active'] ?? true,
                'must_change_password' => true,
            ]);

            $user->syncRoles($roleNames);
            \App\Services\EmployeeSyncService::ensureForStaffUser($user);
            AuditLogger::log('roles_assigned', $user, null, ['roles' => $roleNames]);

            return $user;
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'User created successfully.');
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $roles = Role::when(! request()->user()->isSuperAdmin(), fn ($query) => $query->whereNotIn('name', ['Super Admin', 'Branch Admin']))
            ->when(request()->user()->assignableRoleNames() !== null, fn ($query) => $query->whereIn('name', request()->user()->assignableRoleNames()))
            ->orderBy('name')
            ->get();
        $roleNames = $user->getRoleNames()->all();
        if ($roleNames === []) {
            $roleNames = [match (strtolower($user->role)) {
                'admin', 'institution admin' => 'Institution Admin',
                'super-admin', 'super admin' => 'Super Admin',
                'branch admin' => 'Branch Admin',
                default => ucfirst($user->role),
            }];
        }

        $branches = Branch::where('is_active', true)->orderBy('name')->get();

        return view('InstitutionAdmin.InstitutionAdminUsersEdit', compact('user', 'roles', 'roleNames', 'branches'));
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        $roleNames = $data['roles'];
        $primaryRole = $roleNames[0];

        $updateData = [
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $this->roleValue($primaryRole),
            'branch_id' => $data['branch_id'] ?? null,
            'is_active' => $data['is_active'] ?? false,
            'must_change_password' => $data['must_change_password'] ?? false,
        ];

        if (! empty($data['password'])) {
            $updateData['password'] = Hash::make($data['password']);
            $updateData['must_change_password'] = true;
        }

        $oldRoles = $user->getRoleNames()->all();
        sort($oldRoles);
        sort($roleNames);
        DB::transaction(function () use ($user, $updateData, $oldRoles, $roleNames): void {
            if ($user->id === auth()->id()
                && in_array('Super Admin', $oldRoles, true)
                && ! in_array('Super Admin', $roleNames, true)) {
                throw ValidationException::withMessages([
                    'roles' => 'You cannot remove your own Super Admin role.',
                ]);
            }

            if ($user->id === auth()->id()
                && $user->isSuperAdmin()
                && ! ($updateData['is_active'] ?? true)) {
                throw ValidationException::withMessages([
                    'is_active' => 'You cannot deactivate your own Super Admin account.',
                ]);
            }

            if (in_array('Super Admin', $oldRoles, true)
                && ! in_array('Super Admin', $roleNames, true)) {
                $this->preventRemovingLastSuperAdmin($user);
            }

            if (in_array('Super Admin', $oldRoles, true)
                && ! ($updateData['is_active'] ?? true)) {
                $this->preventRemovingLastSuperAdmin($user);
            }

            $user->update($updateData);
            $user->touch();
            $user->syncRoles($roleNames);

            // Synchronize linked Teacher, Employee, Student, and StaffAttendance records
            $isActive = (bool) $user->is_active;
            if ($teacher = $user->teacher()->withoutGlobalScopes()->first()) {
                $teacherUpdates = [
                    'status' => $isActive ? ($teacher->status === 'inactive' ? 'active' : $teacher->status) : 'inactive',
                ];
                if ($user->branch_id !== null) {
                    $teacherUpdates['branch_id'] = $user->branch_id;
                }
                $teacher->update($teacherUpdates);
            }

            $employee = Employee::withoutGlobalScopes()
                ->where(function ($q) use ($user, $teacher) {
                    $q->where('user_id', $user->id);
                    if ($teacher) {
                        $q->orWhere('teacher_id', $teacher->id);
                    }
                })
                ->first();

            if ($employee) {
                $empUpdates = [
                    'employment_status' => $isActive
                        ? (in_array($employee->employment_status, ['terminated', 'inactive'], true) ? 'active' : $employee->employment_status)
                        : 'terminated',
                ];
                if ($user->branch_id !== null) {
                    $empUpdates['branch_id'] = $user->branch_id;
                }
                $employee->update($empUpdates);
            }

            if ($user->branch_id !== null && ($student = $user->student()->withoutGlobalScopes()->first())) {
                $student->update(['branch_id' => $user->branch_id]);
            }

            if ($teacher || $employee) {
                StaffAttendance::query()
                    ->where(function ($q) use ($teacher, $employee) {
                        if ($teacher) {
                            $q->where('teacher_id', $teacher->id);
                        }
                        if ($employee) {
                            $q->orWhere('employee_id', $employee->id);
                        }
                    })
                    ->update(['staff_name' => $user->name]);
            }

            if ($oldRoles !== $roleNames) {
                AuditLogger::log('roles_assigned', $user, ['roles' => $oldRoles], ['roles' => $roleNames]);
            }
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'User updated successfully.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        DB::transaction(function () use ($user): void {
            if ($user->isSuperAdmin()) {
                $this->preventRemovingLastSuperAdmin($user);
            }

            $user->update(['is_active' => false]);
        });

        return redirect()->route('admin.users.index')
            ->with('success', 'User deactivated.');
    }

    private function roleValue(string $roleName): string
    {
        return match ($roleName) {
            'Super Admin' => 'super-admin',
            'Institution Admin' => 'admin',
            default => strtolower($roleName),
        };
    }

    private function preventRemovingLastSuperAdmin(User $user): void
    {
        Role::query()->where('name', 'Super Admin')->lockForUpdate()->firstOrFail();
        $remaining = User::role('Super Admin')->where('users.id', '!=', $user->id)->count();

        if ($remaining === 0) {
            throw ValidationException::withMessages([
                'roles' => 'The last Super Admin role assignment cannot be removed.',
            ]);
        }
    }
}
