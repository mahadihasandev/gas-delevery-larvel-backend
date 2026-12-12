<?php

namespace App\Modules\Employee\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Auth\Enums\Permission;
use App\Modules\Auth\Enums\UserRole;
use App\Modules\Employee\Http\Requests\Admin\StoreEmployeeRequest;
use App\Modules\Employee\Http\Requests\Admin\UpdateEmployeeRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

/**
 * Strictly Admin-only employee & account management with fine-grained Permission Manager.
 */
class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $roleFilter = (string) $request->query('role', '');
        $search = trim((string) $request->query('search', ''));
        $statusFilter = (string) $request->query('status', '');

        $query = User::query()
            ->withCount(['activeOrders', 'riderOrders'])
            ->orderByRaw("CASE role WHEN 'admin' THEN 1 WHEN 'manager' THEN 2 WHEN 'rider' THEN 3 ELSE 4 END")
            ->orderByDesc('is_active')
            ->orderBy('name');

        if ($roleFilter !== '' && UserRole::tryFrom($roleFilter) !== null) {
            $query->where('role', $roleFilter);
        }

        if ($statusFilter === 'active') {
            $query->where('is_active', true);
        } elseif ($statusFilter === 'inactive') {
            $query->where('is_active', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $roleCounts = User::query()
            ->selectRaw('role, COUNT(*) as aggregate_count')
            ->groupBy('role')
            ->pluck('aggregate_count', 'role');

        return view('admin.employees.index', [
            'employees' => $query->paginate(20)->withQueryString(),
            'roles' => UserRole::cases(),
            'roleCounts' => [
                'all' => (int) $roleCounts->sum(),
                'admin' => (int) ($roleCounts[UserRole::Admin->value] ?? 0),
                'manager' => (int) ($roleCounts[UserRole::Manager->value] ?? 0),
                'rider' => (int) ($roleCounts[UserRole::Rider->value] ?? 0),
                'customer' => (int) ($roleCounts[UserRole::Customer->value] ?? 0),
            ],
            'filters' => [
                'role' => $roleFilter,
                'search' => $search,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.employees.create', [
            'roles' => UserRole::cases(),
            'permissionGroups' => Permission::grouped(),
            'defaultsByRole' => Permission::defaultsByRoleMap(),
            'allowedByRole' => Permission::allowedByRoleMap(),
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $role = UserRole::from($data['role']);

        $permissions = $this->resolvePermissionsPayload(
            $role,
            $request->boolean('permissions_submitted'),
            $data['permissions'] ?? []
        );

        $employee = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $role,
            'permissions' => $permissions,
            'password' => $data['password'],
            'is_active' => $request->boolean('is_active', true),
        ]);

        $employee->forceFill(['email_verified_at' => now()])->save();

        return redirect()
            ->route('admin.employees.edit', $employee)
            ->with('success', "{$role->label()} account created for {$employee->name}.");
    }

    public function edit(User $employee): View
    {
        return view('admin.employees.edit', [
            'employee' => $employee,
            'roles' => UserRole::cases(),
            'permissionGroups' => Permission::grouped(),
            'defaultsByRole' => Permission::defaultsByRoleMap(),
            'allowedByRole' => Permission::allowedByRoleMap(),
            'isSelf' => auth()->id() === $employee->id,
        ]);
    }

    public function update(UpdateEmployeeRequest $request, User $employee): RedirectResponse
    {
        $data = $request->validated();
        $newRole = UserRole::from($data['role']);
        $isActive = $request->boolean('is_active');
        $isSelf = $request->user()->id === $employee->id;

        // Safeguard 1: logged-in admin cannot demote or deactivate themselves
        if ($isSelf && $newRole !== UserRole::Admin) {
            return back()->withInput()->with('error', 'You cannot change your own Admin role.');
        }

        if ($isSelf && ! $isActive) {
            return back()->withInput()->with('error', 'You cannot deactivate your own account.');
        }

        // Safeguard 2: always keep at least one active Admin in the system
        if ($employee->isAdmin() && ($newRole !== UserRole::Admin || ! $isActive)) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $employee->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->withInput()->with('error', 'At least one active Admin account must remain in the system.');
            }
        }

        $permissions = $this->resolvePermissionsPayload(
            $newRole,
            $request->boolean('permissions_submitted'),
            $data['permissions'] ?? []
        );

        // Safeguard 3: logged-in admin cannot strip their own employee-management permission
        if ($isSelf && $permissions !== null && ! in_array(Permission::EmployeesManage->value, $permissions, true)) {
            $permissions[] = Permission::EmployeesManage->value;
        }

        $payload = [
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'role' => $newRole,
            'permissions' => $permissions,
            'is_active' => $isActive,
        ];

        if (! empty($data['password'])) {
            $payload['password'] = $data['password'];
        }

        if (! $isActive || $newRole !== UserRole::Rider) {
            $payload['is_on_duty'] = false;
            $payload['duty_started_at'] = null;
        }

        $employee->update($payload);

        // Revoke active mobile tokens / web sessions when deactivated or password changed
        if (! $isActive || ! empty($data['password'])) {
            $employee->tokens()->delete();
            if (! $isActive && Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $employee->id)->delete();
            }
        }

        return redirect()
            ->route('admin.employees.edit', $employee)
            ->with('success', "Account & permissions updated for {$employee->name}.");
    }

    public function toggleActive(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()->id === $employee->id) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        if ($employee->isAdmin() && $employee->is_active) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $employee->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->with('error', 'At least one active Admin account must remain active.');
            }
        }

        if ($employee->is_active) {
            $employee->update([
                'is_active' => false,
                'is_on_duty' => false,
                'duty_started_at' => null,
            ]);
            $employee->tokens()->delete();
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')->where('user_id', $employee->id)->delete();
            }

            return back()->with('success', "{$employee->name} deactivated and all sessions/tokens revoked.");
        }

        $employee->update(['is_active' => true]);

        return back()->with('success', "{$employee->name} reactivated.");
    }

    public function destroy(Request $request, User $employee): RedirectResponse
    {
        if ($request->user()->id === $employee->id) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        if ($employee->isAdmin()) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $employee->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->with('error', 'Cannot delete the last remaining active Admin account.');
            }
        }

        if ($employee->isRider()) {
            if ($employee->activeOrders()->exists()) {
                return back()->with('error', "Cannot delete {$employee->name} while they have active deliveries assigned. Reassign those orders first or deactivate the account.");
            }

            if ($employee->cashInHand() > 0) {
                return back()->with('error', "Cannot delete {$employee->name} while they still hold unsettled cash. Settle their cash handover first.");
            }
        }

        $name = $employee->name;
        $employee->tokens()->delete();
        if (Schema::hasTable('sessions')) {
            DB::table('sessions')->where('user_id', $employee->id)->delete();
        }
        $employee->delete();

        return redirect()
            ->route('admin.employees.index')
            ->with('success', "Account {$name} permanently deleted.");
    }

    /**
     * Sanitize permissions against role boundaries.
     * Stores `null` when matching role defaults so the UI cleanly distinguishes "Role Defaults" vs "Custom".
     *
     * @param  array<int, mixed>  $rawPermissions
     * @return list<string>|null
     */
    private function resolvePermissionsPayload(UserRole $role, bool $submitted, array $rawPermissions): ?array
    {
        if (! $submitted) {
            return null;
        }

        $sanitized = Permission::sanitizeForRole($role, $rawPermissions);
        $defaults = Permission::defaultsForRole($role);

        $sortedSanitized = $sanitized;
        $sortedDefaults = $defaults;
        sort($sortedSanitized);
        sort($sortedDefaults);

        if ($sortedSanitized === $sortedDefaults) {
            return null;
        }

        return $sanitized;
    }
}
