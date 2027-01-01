<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Models\WajibPajak;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_admin_can_list_only_the_three_supported_roles_and_permissions(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/roles')->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonFragment(['kode' => 'SUPER_ADMIN'])
            ->assertJsonFragment(['kode' => 'PETUGAS_PENDAFTARAN'])
            ->assertJsonFragment(['kode' => 'WAJIB_PAJAK']);
    }

    public function test_admin_can_assign_allowed_permissions_to_a_supported_role(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        $officer = Role::query()->where('kode_role', 'PETUGAS_PENDAFTARAN')->firstOrFail();
        $permissionIds = Permission::query()->whereIn('kode_permission', ['wp.lihat', 'op.lihat'])->pluck('id')->all();
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/roles/'.$officer->id.'/permissions', [
            'permission_ids' => $permissionIds,
        ])->assertOk()->assertJsonPath('data.kode', 'PETUGAS_PENDAFTARAN');

        sort($permissionIds);
        $this->assertSame(
            $permissionIds,
            DB::table('role_permissions')->where('role_id', $officer->id)->orderBy('permission_id')->pluck('permission_id')->all(),
        );
    }

    public function test_admin_cannot_assign_permissions_outside_the_three_role_scope(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        $adminRole = Role::query()->where('kode_role', 'SUPER_ADMIN')->firstOrFail();
        $legacyPermission = Permission::query()->where('kode_permission', 'pendataan.kelola')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/roles/'.$adminRole->id.'/permissions', [
            'permission_ids' => [$legacyPermission->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('permission_ids.0');
    }

    public function test_revoked_permission_blocks_api_and_web_route_access(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        $officer = $this->userWithRole('PETUGAS_PENDAFTARAN');
        $officerRole = Role::query()->where('kode_role', 'PETUGAS_PENDAFTARAN')->firstOrFail();
        $wajibPajak = WajibPajak::query()->firstOrFail();
        $wajibPajak->update(['status' => 'MENUNGGU_VERIFIKASI']);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/roles/'.$officerRole->id.'/permissions', [
            'permission_ids' => [],
        ])->assertOk();

        Sanctum::actingAs($officer);
        $this->getJson('/api/v1/dashboard')->assertForbidden();
        $this->getJson('/api/v1/wajib-pajak')->assertForbidden();
        $this->postJson('/api/v1/wajib-pajak/'.$wajibPajak->id.'/verify')->assertForbidden();
        $this->assertSame('MENUNGGU_VERIFIKASI', $wajibPajak->fresh()->status);

        $this->actingAs($officer);
        $this->get(route('dashboard'))->assertForbidden();
        $this->get(route('wajib-pajak.index'))->assertForbidden();
    }

    public function test_user_role_assignment_rejects_unsupported_roles_and_self_role_changes(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        $taxpayerRole = Role::query()->where('kode_role', 'WAJIB_PAJAK')->firstOrFail();
        $legacyRole = Role::query()->create(['kode_role' => 'LEGACY_AUDITOR', 'nama_role' => 'Legacy Auditor']);
        $target = User::query()->create([
            'role_id' => $taxpayerRole->id,
            'name' => 'Target User',
            'email' => 'target-user@example.test',
            'password' => 'password123',
            'status' => 'AKTIF',
        ]);
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/users/'.$target->id, [
            'name' => $target->name,
            'email' => $target->email,
            'role_id' => $legacyRole->id,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('role_id');

        $this->assertSame($taxpayerRole->id, $target->fresh()->role_id);
        $this->putJson('/api/v1/users/'.$admin->id, [
            'name' => $admin->name,
            'email' => $admin->email,
            'role_id' => $taxpayerRole->id,
        ])->assertUnprocessable();
        $this->postJson('/api/v1/users/'.$admin->id.'/deactivate')->assertUnprocessable();

        $this->assertSame('SUPER_ADMIN', $admin->fresh()->role->kode_role);
        $this->assertSame('AKTIF', $admin->fresh()->status);
    }

    public function test_revoked_admin_permissions_block_role_and_user_management_routes(): void
    {
        $admin = $this->userWithRole('SUPER_ADMIN');
        $adminRole = Role::query()->where('kode_role', 'SUPER_ADMIN')->firstOrFail();
        Sanctum::actingAs($admin);

        $this->putJson('/api/v1/roles/'.$adminRole->id.'/permissions', [
            'permission_ids' => [],
        ])->assertOk();

        $this->getJson('/api/v1/roles')->assertForbidden();
        $this->getJson('/api/v1/users')->assertForbidden();

        $this->actingAs($admin);
        $this->get(route('users.index'))->assertForbidden();
    }

    public function test_non_admin_cannot_list_or_assign_roles(): void
    {
        Sanctum::actingAs($this->userWithRole('PETUGAS_PENDAFTARAN'));
        $role = Role::query()->where('kode_role', 'WAJIB_PAJAK')->firstOrFail();

        $this->getJson('/api/v1/roles')->assertForbidden();
        $this->putJson('/api/v1/roles/'.$role->id.'/permissions', ['permission_ids' => []])->assertForbidden();
    }

    private function userWithRole(string $roleCode): User
    {
        return User::query()->whereHas('role', fn ($query) => $query->where('kode_role', $roleCode))->firstOrFail();
    }
}
