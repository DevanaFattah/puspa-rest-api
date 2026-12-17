<?php

namespace Database\Seeders;

use App\Support\AdminMenuPermissionMap;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class AdminTypesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $defaultAdminTypes = [
            [
                'name' => 'admin-keuangan',
                'display_name' => 'Admin Keuangan',
                'checkedIds' => ['dashboard', 'admin', 'keuangan', 'ubah_profile', 'ubah_password'],
            ],
            [
                'name' => 'admin-presensi',
                'display_name' => 'Admin Presensi',
                'checkedIds' => ['dashboard', 'terapis_show', 'pasien_anak', 'presensi', 'ubah_profile', 'ubah_password'],
            ],
            [
                'name' => 'admin-layanan',
                'display_name' => 'Admin Layanan',
                'checkedIds' => [
                    'dashboard',
                    'terapis_show',
                    'pasien_anak',
                    'observasi',
                    'asesmen',
                    'terapi_menu',
                    'laporan_soap',
                    'ubah_profile',
                    'ubah_password',
                ],
            ],
        ];

        foreach ($defaultAdminTypes as $item) {
            $role = Role::firstOrCreate(
                [
                    'name' => $item['name'],
                    'guard_name' => 'api',
                ],
                [
                    'display_name' => $item['display_name'],
                ]
            );

            if ($role->display_name !== $item['display_name']) {
                $role->display_name = $item['display_name'];
                $role->save();
            }

            $permissionNames = AdminMenuPermissionMap::menuIdsToPermissions($item['checkedIds']);
            foreach ($permissionNames as $permName) {
                Permission::firstOrCreate([
                    'name' => $permName,
                    'guard_name' => 'api',
                ]);
            }

            $permissions = Permission::whereIn('name', $permissionNames)
                ->where('guard_name', 'api')
                ->get();

            $role->syncPermissions($permissions);
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
}

