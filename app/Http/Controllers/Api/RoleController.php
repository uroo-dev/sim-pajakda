<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Role\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class RoleController extends Controller
{
    public function index(): JsonResponse
    {
        $roles = Role::query()
            ->whereIn('kode_role', UpdateRolePermissionsRequest::ALLOWED_ROLE_CODES)
            ->orderBy('id')
            ->get()
            ->map(fn (Role $role): array => $this->formatRole($role));

        $permissions = Permission::query()
            ->whereIn('kode_permission', UpdateRolePermissionsRequest::ALLOWED_PERMISSION_CODES)
            ->orderBy('modul')
            ->orderBy('kode_permission')
            ->get(['id', 'kode_permission', 'nama_permission', 'modul']);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $roles,
            'permissions' => $permissions,
        ]);
    }

    public function updatePermissions(UpdateRolePermissionsRequest $request, Role $role): JsonResponse
    {
        $permissionIds = $request->validated('permission_ids');
        $permissionCodes = Permission::query()
            ->whereIn('id', $permissionIds)
            ->orderBy('kode_permission')
            ->pluck('kode_permission')
            ->all();
        $before = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $role->id)
            ->whereIn('permissions.kode_permission', UpdateRolePermissionsRequest::ALLOWED_PERMISSION_CODES)
            ->orderBy('permissions.kode_permission')
            ->pluck('permissions.kode_permission')
            ->all();

        DB::transaction(function () use ($role, $permissionIds, $permissionCodes, $before): void {
            DB::table('role_permissions')
                ->where('role_id', $role->id)
                ->whereIn('permission_id', function ($query): void {
                    $query->select('id')
                        ->from('permissions')
                        ->whereIn('kode_permission', UpdateRolePermissionsRequest::ALLOWED_PERMISSION_CODES);
                })
                ->delete();

            foreach ($permissionIds as $permissionId) {
                DB::table('role_permissions')->insert([
                    'role_id' => $role->id,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                ]);
            }

            $this->recordAudit('ROLE_PERMISSIONS_UPDATE', 'roles', $role->id, ['permissions' => $before], ['permissions' => $permissionCodes]);
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Permission role berhasil diperbarui.',
            'data' => $this->formatRole($role),
        ]);
    }

    /** @return array{id: int, kode: string, nama: string, permissions: list<array{id: int, kode: string, nama: string, modul: ?string}>} */
    private function formatRole(Role $role): array
    {
        $permissions = DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $role->id)
            ->whereIn('permissions.kode_permission', UpdateRolePermissionsRequest::ALLOWED_PERMISSION_CODES)
            ->orderBy('permissions.kode_permission')
            ->get(['permissions.id', 'permissions.kode_permission', 'permissions.nama_permission', 'permissions.modul'])
            ->map(fn (object $permission): array => [
                'id' => (int) $permission->id,
                'kode' => $permission->kode_permission,
                'nama' => $permission->nama_permission,
                'modul' => $permission->modul,
            ])
            ->all();

        return [
            'id' => (int) $role->id,
            'kode' => $role->kode_role,
            'nama' => $role->nama_role,
            'permissions' => $permissions,
        ];
    }
}
