<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AuthAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_login_redirects_super_admin_to_dashboard(): void
    {
        $user = $this->createUserWithRole('SUPER_ADMIN');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_web_login_redirects_registration_officer_to_dashboard(): void
    {
        $user = $this->createUserWithRole('PETUGAS_PENDAFTARAN');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_web_login_redirects_taxpayer_to_portal_dashboard(): void
    {
        $user = $this->createUserWithRole('WAJIB_PAJAK');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect(route('portal.dashboard'));
    }

    public function test_web_login_rejects_role_outside_the_allowed_scope(): void
    {
        $user = $this->createUserWithRole('AUDITOR');

        $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password123',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_api_route_groups_enforce_admin_front_office_and_portal_roles(): void
    {
        $officer = $this->createUserWithRole('PETUGAS_PENDAFTARAN');
        Sanctum::actingAs($officer);

        $this->getJson('/api/v1/users')->assertForbidden();

        $admin = $this->createUserWithRole('SUPER_ADMIN');
        Sanctum::actingAs($admin);

        $this->getJson('/api/v1/billing')->assertForbidden();

        $taxpayer = $this->createUserWithRole('WAJIB_PAJAK');
        $permissionId = DB::table('permissions')->insertGetId([
            'kode_permission' => 'wp.lihat',
            'nama_permission' => 'Lihat data WP',
            'created_at' => now(),
        ]);
        DB::table('role_permissions')->insert([
            'role_id' => $taxpayer->role_id,
            'permission_id' => $permissionId,
            'created_at' => now(),
        ]);
        Sanctum::actingAs($taxpayer);

        $this->getJson('/api/v1/dashboard')->assertOk();
    }

    public function test_api_login_returns_the_allowed_role_and_rejects_other_roles(): void
    {
        $taxpayer = $this->createUserWithRole('WAJIB_PAJAK');

        $this->postJson('/api/v1/auth/login', [
            'email' => $taxpayer->email,
            'password' => 'password123',
            'device_name' => 'test-device',
        ])->assertOk()
            ->assertJsonPath('data.user.role.kode', 'WAJIB_PAJAK')
            ->assertJsonPath('data.user.role.scope', 'portal.dashboard');

        $outsideScope = $this->createUserWithRole('AUDITOR');

        $this->postJson('/api/v1/auth/login', [
            'email' => $outsideScope->email,
            'password' => 'password123',
        ])->assertForbidden()
            ->assertJsonPath('success', false);
    }

    public function test_web_profile_and_password_updates_are_validated_and_audited(): void
    {
        $user = $this->createUserWithRole('SUPER_ADMIN');
        $this->actingAs($user);

        $this->put(route('profile.update'), [
            'name' => 'Nama Baru',
            'email' => 'BARU@example.test',
            'no_hp' => '08123456789',
        ])->assertRedirect(route('profile'));

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
            'name' => 'Nama Baru',
            'email' => 'baru@example.test',
            'no_hp' => '08123456789',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'aktivitas' => 'PROFILE_UPDATE',
        ]);
        $user->createToken('api-device');

        $this->put(route('profile.password'), [
            'current_password' => 'incorrect-current-password',
            'password' => 'a-new-password-456',
            'password_confirmation' => 'a-new-password-456',
        ])->assertSessionHasErrors('current_password');

        $this->put(route('profile.password'), [
            'current_password' => 'password123',
            'password' => 'a-new-password-456',
            'password_confirmation' => 'a-new-password-456',
        ])->assertRedirect(route('profile'));

        $this->assertTrue(Hash::check('a-new-password-456', $user->fresh()->password));
        $this->assertSame(0, $user->tokens()->count());
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'aktivitas' => 'PASSWORD_UPDATE',
        ]);
    }

    public function test_api_password_change_revokes_existing_personal_access_tokens(): void
    {
        $user = $this->createUserWithRole('WAJIB_PAJAK');
        $user->createToken('trusted-device');
        $user->createToken('other-device');
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'password123',
            'password' => 'new-secure-password-123',
            'password_confirmation' => 'new-secure-password-123',
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());
        $this->assertTrue(Hash::check('new-secure-password-123', $user->fresh()->password));
    }

    public function test_api_profile_and_password_updates_validate_current_password(): void
    {
        $user = $this->createUserWithRole('WAJIB_PAJAK');
        Sanctum::actingAs($user);

        $this->putJson('/api/v1/auth/profile', [
            'name' => 'Nama API',
            'email' => 'api@example.test',
            'no_hp' => null,
        ])->assertOk()
            ->assertJsonPath('data.name', 'Nama API');

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'password-salah',
            'password' => 'another-new-password',
            'password_confirmation' => 'another-new-password',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('current_password');

        $this->putJson('/api/v1/auth/password', [
            'current_password' => 'password123',
            'password' => 'another-new-password',
            'password_confirmation' => 'another-new-password',
        ])->assertOk();

        $this->assertTrue(Hash::check('another-new-password', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'aktivitas' => 'PROFILE_UPDATE',
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $user->id,
            'aktivitas' => 'PASSWORD_UPDATE',
        ]);
    }

    private function createUserWithRole(string $roleCode): User
    {
        $role = Role::query()->firstOrCreate(
            ['kode_role' => $roleCode],
            ['nama_role' => $roleCode],
        );

        return User::query()->create([
            'role_id' => $role->id,
            'name' => 'Auth Test User',
            'email' => strtolower($roleCode).'@example.test',
            'password' => 'password123',
            'status' => 'AKTIF',
        ]);
    }
}
