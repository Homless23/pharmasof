<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Services\ActivityLogService;
use App\Services\RoleAssignmentPolicyService;
use App\Support\CurrentPharmacy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly RoleAssignmentPolicyService $rolePolicy,
    ) {
    }

    public function index()
    {
        $pharmacyId = (int) app(CurrentPharmacy::class)->id();

        return view('admin.users.index', [
            'users' => User::query()->where('pharmacy_id', $pharmacyId)->with('roles')->orderBy('name')->get(),
            'roles' => Role::query()->whereIn('name', ['Owner', 'Manager', 'Pharmacist', 'Cashier'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['required', 'integer', Rule::exists('roles', 'id')],
        ]);

        $contextPharmacyId = (int) app(CurrentPharmacy::class)->id();
        $roleIds = $this->rolePolicy->validateAndNormalizeRoleIds($validated['role_ids']);
        $this->rolePolicy->assertOwnerCanAssign($request->user(), $contextPharmacyId, $contextPharmacyId);

        $user = User::query()->create([
            'pharmacy_id' => $contextPharmacyId,
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
        ]);
        $user->roles()->sync($roleIds);
        $roleNames = Role::query()->whereIn('id', $roleIds)->pluck('name')->values()->all();
        app(ActivityLogService::class)->log(
            'role_sync',
            'users',
            (int) $user->id,
            [],
            ['role_ids' => $roleIds, 'role_names' => $roleNames],
            (int) $request->user()->id,
            $request
        );

        return redirect()->route('admin.users.index')->with('status', 'User created.');
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        abort_unless((int) $user->pharmacy_id === (int) app(CurrentPharmacy::class)->id(), 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:180', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
            'role_ids' => ['required', 'array', 'min:1'],
            'role_ids.*' => ['required', 'integer', Rule::exists('roles', 'id')],
        ]);

        $contextPharmacyId = (int) app(CurrentPharmacy::class)->id();
        $this->rolePolicy->assertOwnerCanAssign($request->user(), (int) $user->pharmacy_id, $contextPharmacyId);
        $roleIds = $this->rolePolicy->validateAndNormalizeRoleIds($validated['role_ids']);
        $this->assertAtLeastOneOwner($user, $roleIds);

        $update = [
            'name' => $validated['name'],
            'email' => $validated['email'],
        ];
        if (! empty($validated['password'])) {
            $update['password'] = $validated['password'];
        }

        $user->update($update);
        $oldRoleIds = $user->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all();
        $user->roles()->sync($roleIds);
        $roleNames = Role::query()->whereIn('id', $roleIds)->pluck('name')->values()->all();
        app(ActivityLogService::class)->log(
            'role_sync',
            'users',
            (int) $user->id,
            ['role_ids' => $oldRoleIds],
            ['role_ids' => $roleIds, 'role_names' => $roleNames],
            (int) $request->user()->id,
            $request
        );

        return redirect()->route('admin.users.index')->with('status', 'User updated.');
    }

    private function assertAtLeastOneOwner(User $user, array $targetRoleIds): void
    {
        $ownerRole = Role::query()->where('name', 'Owner')->first();
        if (! $ownerRole) {
            return;
        }

        $isOwnerNow = $user->roles()->where('roles.id', $ownerRole->id)->exists();
        $willBeOwner = in_array($ownerRole->id, array_map('intval', $targetRoleIds), true);
        if (! $isOwnerNow || $willBeOwner) {
            return;
        }

        $ownerCount = User::query()
            ->where('pharmacy_id', (int) app(CurrentPharmacy::class)->id())
            ->whereHas('roles', fn ($query) => $query->where('roles.id', $ownerRole->id))
            ->count();

        if ($ownerCount <= 1) {
            throw ValidationException::withMessages([
                'role_ids' => 'At least one Owner user is required.',
            ]);
        }
    }
}
