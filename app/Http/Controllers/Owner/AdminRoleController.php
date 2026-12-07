<?php

namespace App\Http\Controllers\Owner;

use App\Actions\Owner\CreateAdminRoleAction;
use App\Actions\Owner\DeleteAdminRoleAction;
use App\Actions\Owner\UpdateAdminRoleAction;
use App\Http\Controllers\Controller;
use App\Http\Helpers\ResponseFormatter;
use App\Http\Requests\Owner\StoreAdminRoleRequest;
use App\Http\Requests\Owner\UpdateAdminRoleRequest;
use App\Models\User;
use App\Support\AdminMenuPermissionMap;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class AdminRoleController extends Controller
{
    use ResponseFormatter;

    private function formatDisplayName(Role $role): string
    {
        return $role->display_name ?: Str::title(str_replace('-', ' ', $role->name));
    }

    /**
     * Display a listing of admin roles with checkedIds and user count.
     */
    public function index(): JsonResponse
    {
        // Exclude clinical/parent/school/executive roles to focus on Admin variations
        $roles = Role::with('permissions')
            ->whereNotIn('name', ['owner', 'manager', 'asesor', 'terapis', 'user', 'sekolah'])
            ->get();

        $data = $roles->map(function ($role) {
            $permissionNames = $role->permissions->pluck('name')->toArray();
            $checkedIds = AdminMenuPermissionMap::permissionsToMenuIds($permissionNames);
            $usersCount = DB::table('model_has_roles')->where('role_id', $role->id)->count();
            $displayName = $this->formatDisplayName($role);

            return [
                'id' => (string) $role->id,
                'name' => $role->name,
                'display_name' => $displayName,
                'desc' => $role->name === 'admin' ? 'Akses penuh seluruh modul operasional admin.' : "Mengelola tugas {$displayName}.",
                'checkedIds' => $checkedIds,
                'users_count' => $usersCount,
            ];
        });

        return $this->successResponse($data, 'Daftar Jenis Admin Berhasil Diambil', 200);
    }

    /**
     * Store a newly created admin role.
     */
    public function store(StoreAdminRoleRequest $request, CreateAdminRoleAction $action): JsonResponse
    {
        $role = $action->execute($request->validated());
        $permissionNames = $role->permissions->pluck('name')->toArray();
        $displayName = $this->formatDisplayName($role);

        return $this->successResponse([
            'id' => (string) $role->id,
            'name' => $role->name,
            'display_name' => $displayName,
            'desc' => "Mengelola tugas {$displayName}.",
            'checkedIds' => AdminMenuPermissionMap::permissionsToMenuIds($permissionNames),
        ], "Jenis admin '{$displayName}' berhasil dibuat", 201);
    }

    /**
     * Update the specified admin role.
     */
    public function update(UpdateAdminRoleRequest $request, Role $role, UpdateAdminRoleAction $action): JsonResponse
    {
        $updated = $action->execute($role, $request->validated());
        $permissionNames = $updated->permissions->pluck('name')->toArray();
        $displayName = $this->formatDisplayName($updated);

        return $this->successResponse([
            'id' => (string) $updated->id,
            'name' => $updated->name,
            'display_name' => $displayName,
            'checkedIds' => AdminMenuPermissionMap::permissionsToMenuIds($permissionNames),
        ], 'Hak akses berhasil disimpan', 200);
    }

    /**
     * Remove the specified admin role.
     */
    public function destroy(Role $role, DeleteAdminRoleAction $action): JsonResponse
    {
        $displayName = $this->formatDisplayName($role);
        $action->execute($role);

        return $this->successResponse([], "Jenis admin '{$displayName}' berhasil dihapus", 200);
    }

    /**
     * Get list of admin users assigned to this role ("siapa saja yang terlibat").
     */
    public function users(Role $role): JsonResponse
    {
        $users = User::role($role->name)->with('admin')->get();
        $displayName = $this->formatDisplayName($role);

        $data = $users->map(function (User $user) {
            $name = $user->admin?->admin_name ?? $user->username;
            $phone = $user->admin?->admin_phone ?? '-';
            return [
                'user_id' => $user->id,
                'admin_id' => $user->admin?->id,
                'name' => $name,
                'admin_name' => $name,
                'email' => $user->email,
                'phone' => $phone,
                'admin_phone' => $phone,
                'is_active' => $user->is_active,
                'created_at' => $user->created_at?->format('d F Y H:i:s'),
            ];
        });

        return $this->successResponse($data, "Daftar pengguna dengan peran '{$displayName}'", 200);
    }
}

