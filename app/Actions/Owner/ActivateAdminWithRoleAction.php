<?php

namespace App\Actions\Owner;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class ActivateAdminWithRoleAction
{
    /**
     * Activate an admin user account and assign the selected admin role.
     *
     * @param User $user
     * @param string|null $roleNameOrId
     * @return User
     */
    public function execute(User $user, ?string $roleNameOrId = null): User
    {
        return DB::transaction(function () use ($user, $roleNameOrId) {
            $user->forceFill([
                'is_active' => true,
            ])->save();

            // Ensure system roles exist for the api guard
            Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'api']);
            Role::firstOrCreate(['name' => 'manager', 'guard_name' => 'api']);
            Role::firstOrCreate(['name' => 'owner', 'guard_name' => 'api']);

            if (!empty($roleNameOrId)) {
                // Determine target role by id, name, or display_name
                $targetRole = Role::where('name', $roleNameOrId)
                    ->orWhere('id', $roleNameOrId)
                    ->orWhere('display_name', $roleNameOrId)
                    ->first();

                // Map UI role IDs if applicable (e.g. "keuangan" => "admin-keuangan")
                if (!$targetRole) {
                    $aliases = [
                        'keuangan' => 'admin-keuangan',
                        'presensi' => 'admin-presensi',
                        'layanan' => 'admin-layanan',
                    ];
                    if (isset($aliases[strtolower($roleNameOrId)])) {
                        $targetRole = Role::where('name', $aliases[strtolower($roleNameOrId)])->first();
                    }
                }

                if ($targetRole) {
                    // Single role per user: assign only the target role
                    $user->syncRoles([$targetRole->name]);
                } else {
                    // Fallback to default admin role
                    if (!$user->hasRole('admin', 'api')) {
                        $user->syncRoles(['admin']);
                    }
                }
            } else {
                if (!$user->hasRole('admin', 'api')) {
                    $user->syncRoles(['admin']);
                }
            }

            return $user->fresh(['roles', 'admin']);
        });
    }
}
