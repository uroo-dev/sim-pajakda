<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $users = User::query()->with('role')->orderBy('id')->paginate(min(max($request->integer('per_page', 15), 1), 100));

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($users->items())->map(fn (User $user) => $this->formatUser($user))->all(),
            'meta' => ['current_page' => $users->currentPage(), 'per_page' => $users->perPage(), 'total' => $users->total(), 'last_page' => $users->lastPage()],
        ]);
    }

    public function show(User $user): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'OK', 'data' => $this->formatUser($user->load('role'))]);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $user = DB::transaction(function () use ($request): User {
            $user = User::query()->create($request->validated() + ['status' => 'AKTIF']);
            $user->load('role');
            $this->recordAudit('USER_CREATE', 'users', $user->id, null, $this->formatUser($user));

            return $user;
        }, 3);

        return response()->json(['success' => true, 'message' => 'User berhasil dibuat.', 'data' => $this->formatUser($user)], 201);
    }

    public function update(UpdateUserRequest $request, User $user): JsonResponse
    {
        $data = $request->validated();
        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            return response()->json(['success' => false, 'message' => 'Anda tidak dapat mengubah role sendiri.'], 422);
        }

        $before = $this->formatUser($user->load('role'));
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        DB::transaction(function () use ($user, $data, $before): void {
            $user->update($data);
            $user->refresh()->load('role');
            $this->recordAudit('USER_UPDATE', 'users', $user->id, $before, $this->formatUser($user));
        }, 3);

        return response()->json(['success' => true, 'message' => 'User berhasil diperbarui.', 'data' => $this->formatUser($user->refresh()->load('role'))]);
    }

    public function deactivate(Request $request, User $user): JsonResponse
    {
        if ($user->is($request->user())) {
            return response()->json(['success' => false, 'message' => 'Anda tidak dapat menonaktifkan akun sendiri.'], 422);
        }

        $tokenCount = DB::transaction(function () use ($user): int {
            $user->update(['status' => 'NONAKTIF']);
            $count = $user->tokens()->count();
            $user->tokens()->delete();
            $this->recordAudit('USER_DEACTIVATE', 'users', $user->id, ['status' => 'AKTIF'], ['status' => 'NONAKTIF', 'tokens_revoked' => $count]);

            return $count;
        }, 3);

        return response()->json(['success' => true, 'message' => "User dinonaktifkan. {$tokenCount} token telah dihapus."]);
    }

    public function activate(User $user): JsonResponse
    {
        DB::transaction(function () use ($user): void {
            $user->update(['status' => 'AKTIF']);
            $this->recordAudit('USER_ACTIVATE', 'users', $user->id, ['status' => 'NONAKTIF'], ['status' => 'AKTIF']);
        }, 3);

        return response()->json(['success' => true, 'message' => 'User berhasil diaktifkan kembali.', 'data' => $this->formatUser($user->refresh()->load('role'))]);
    }

    /** @return array<string, mixed> */
    private function formatUser(User $user): array
    {
        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'no_hp' => $user->no_hp,
            'jabatan' => $user->jabatan,
            'status' => $user->status,
            'last_login_at' => $user->last_login_at?->toIso8601String(),
            'role' => $user->role ? ['id' => $user->role->id, 'kode' => $user->role->kode_role, 'nama' => $user->role->nama_role] : null,
        ];
    }
}
