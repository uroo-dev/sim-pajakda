<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ApiLoginRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function login(ApiLoginRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = User::with('role')->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->recordAudit(
                'LOGIN_GAGAL',
                'users',
                $user?->id,
                null,
                ['email' => $data['email'], 'channel' => 'api'],
                $user?->id,
            );

            return response()->json([
                'success' => false,
                'message' => 'Email atau password tidak valid.',
            ], 401);
        }

        if ($user->status !== 'AKTIF' || ! $user->role_id) {
            $this->recordAudit(
                'LOGIN_BLOKIR_NONAKTIF',
                'users',
                $user->id,
                null,
                ['email' => $user->email, 'status' => $user->status, 'channel' => 'api'],
                $user->id,
            );

            return response()->json([
                'success' => false,
                'message' => 'Akun tidak aktif atau belum memiliki role.',
            ], 403);
        }

        if (! $user->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK')) {
            $this->recordAudit(
                'LOGIN_BLOKIR_ROLE',
                'users',
                $user->id,
                null,
                ['email' => $user->email, 'role' => $user->role->kode_role, 'channel' => 'api'],
                $user->id,
            );

            return response()->json([
                'success' => false,
                'message' => 'Role akun tidak diizinkan untuk masuk.',
            ], 403);
        }

        $user->update(['last_login_at' => now()]);
        $token = $user->createToken(($data['device_name'] ?? null) ?: 'api-client')->plainTextToken;

        $this->recordAudit(
            'LOGIN_SUKSES',
            'users',
            $user->id,
            null,
            ['email' => $user->email, 'channel' => 'api'],
            $user->id,
        );

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',
            'data' => [
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => [
                        'kode' => $user->role->kode_role,
                        'nama' => $user->role->nama_role,
                        'scope' => $this->routeForRole($user),
                    ],
                ],
                'token' => $token,
                'token_type' => 'Bearer',
            ],
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        $user = $request->user()->load('role');

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => [
                    'kode' => $user->role->kode_role,
                    'nama' => $user->role->nama_role,
                    'scope' => $this->routeForRole($user),
                ],
            ],
        ]);
    }

    public function updateProfile(UpdateProfileRequest $request): JsonResponse
    {
        $user = $request->user();
        $before = $user->only(['name', 'email', 'no_hp']);

        DB::transaction(function () use ($user, $request, $before): void {
            $user->fill($request->validated())->save();
            $this->recordAudit(
                'PROFILE_UPDATE',
                'users',
                $user->id,
                $before,
                $user->only(['name', 'email', 'no_hp']),
                $user->id,
            );
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $user->only(['id', 'name', 'email', 'no_hp']),
        ]);
    }

    public function updatePassword(UpdatePasswordRequest $request): JsonResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $request): void {
            $user->password = $request->validated('password');
            $user->save();
            $user->tokens()->delete();
            $this->recordAudit('PASSWORD_UPDATE', 'users', $user->id, null, null, $user->id);
        }, 3);

        return response()->json([
            'success' => true,
            'message' => 'Kata sandi berhasil diperbarui.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $actorId = $request->user()->id;
        $request->user()->currentAccessToken()->delete();

        $this->recordAudit('LOGOUT', 'users', $actorId, null, null, $actorId);

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
        ]);
    }

    private function routeForRole(User $user): ?string
    {
        return match ($user->role?->kode_role) {
            'WAJIB_PAJAK' => 'portal.dashboard',
            'SUPER_ADMIN', 'PETUGAS_PENDAFTARAN' => 'dashboard',
            default => null,
        };
    }
}
