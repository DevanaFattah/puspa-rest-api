<?php

namespace App\Actions\Owner;

use App\Support\AdminMenuPermissionMap;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class CreateAdminRoleAction
{
    /**
     * Create a new custom admin role and assign selected menu permissions.
     */
    public function execute(array $data): Role
    {
        return DB::transaction(function () use ($data) {
            $displayName = $data['display_name'];
            $slugName = $data['name'] ?? Str::slug($displayName);

            $role = Role::create([
                'name' => $slugName ?: $displayName,
                'display_name' => $displayName,
                'guard_name' => 'api',
            ]);

            $menuIds = $data['checkedIds'] ?? AdminMenuPermissionMap::WAJIB_LEAF_IDS;
            $permissionNames = AdminMenuPermissionMap::menuIdsToPermissions($menuIds);

            $permissions = collect($permissionNames)->map(function ($permName) {
                return Permission::firstOrCreate([
                    'name' => $permName,
                    'guard_name' => 'api',
                ]);
            });

            $role->syncPermissions($permissions);
            app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

            return $role;
        });
    }
}

