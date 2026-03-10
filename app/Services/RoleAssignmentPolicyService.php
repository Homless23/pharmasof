<?php

namespace App\Services;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\ValidationException;

class RoleAssignmentPolicyService
{
    /**
     * @return array<int,int>
     */
    public function validateAndNormalizeRoleIds(array $roleIds): array
    {
        $normalized = array_values(array_unique(array_map('intval', $roleIds)));
        $roles = Role::query()->whereIn('id', $normalized)->get(['id', 'name']);
        if ($roles->count() !== count($normalized)) {
            throw ValidationException::withMessages([
                'role_ids' => 'One or more selected roles are invalid.',
            ]);
        }

        $allowed = ['Owner', 'Manager', 'Pharmacist', 'Cashier'];
        $unknown = $roles->pluck('name')->filter(fn (string $name) => ! in_array($name, $allowed, true))->values();
        if ($unknown->isNotEmpty()) {
            throw ValidationException::withMessages([
                'role_ids' => 'Unsupported role selected: '.$unknown->implode(', '),
            ]);
        }

        $hasOwner = $roles->contains('name', 'Owner');
        if ($hasOwner && count($normalized) > 1) {
            throw ValidationException::withMessages([
                'role_ids' => 'Owner role cannot be combined with other roles.',
            ]);
        }

        return $normalized;
    }

    public function assertOwnerCanAssign(User $actor, int $targetPharmacyId, int $contextPharmacyId): void
    {
        if (! $actor->hasRole('Owner')) {
            throw ValidationException::withMessages([
                'role_ids' => 'Only Owner can assign roles.',
            ]);
        }

        if ($targetPharmacyId !== $contextPharmacyId) {
            throw ValidationException::withMessages([
                'role_ids' => 'Role assignments must stay within current pharmacy context.',
            ]);
        }
    }
}
