<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('user.index', ['users' => User::query()->with('role')->orderBy('id')->paginate(15)]);
    }

    public function create(): View
    {
        return view('user.create', ['roles' => $this->allowedRoles()]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = DB::transaction(function () use ($data): User {
            $user = User::query()->create($data + ['status' => 'AKTIF']);
            $user->load('role');
            $this->recordAudit('USER_CREATE', 'users', $user->id, null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->kode_role,
                'channel' => 'web',
            ]);

            return $user;
        }, 3);

        return redirect()->route('users.index')->with('status', 'User berhasil dibuat.');
    }

    public function edit(User $user): View
    {
        return view('user.edit', ['user' => $user, 'roles' => $this->allowedRoles()]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();
        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            return back()->withErrors(['role_id' => 'Anda tidak dapat mengubah role sendiri.'])->withInput();
        }

        $user->load('role');
        $before = ['name' => $user->name, 'email' => $user->email, 'role' => $user->role?->kode_role];
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }
        DB::transaction(function () use ($user, $data, $before): void {
            $user->update($data);
            $user->refresh()->load('role');
            $this->recordAudit('USER_UPDATE', 'users', $user->id, $before, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role?->kode_role,
            ]);
        }, 3);

        return redirect()->route('users.index')->with('status', 'User berhasil diperbarui.');
    }

    public function deactivate(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->withErrors(['error' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
        }

        DB::transaction(function () use ($user): void {
            $user->update(['status' => 'NONAKTIF']);
            $user->tokens()->delete();
            $this->recordAudit('USER_DEACTIVATE', 'users', $user->id, ['status' => 'AKTIF'], ['status' => 'NONAKTIF', 'channel' => 'web']);
        }, 3);

        return redirect()->route('users.index')->with('status', 'User berhasil dinonaktifkan.');
    }

    public function activate(User $user): RedirectResponse
    {
        DB::transaction(function () use ($user): void {
            $user->update(['status' => 'AKTIF']);
            $this->recordAudit('USER_ACTIVATE', 'users', $user->id, ['status' => 'NONAKTIF'], ['status' => 'AKTIF', 'channel' => 'web']);
        }, 3);

        return redirect()->route('users.index')->with('status', 'User berhasil diaktifkan kembali.');
    }

    private function allowedRoles(): Collection
    {
        return Role::query()
            ->whereIn('kode_role', ['SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK'])
            ->orderBy('nama_role')
            ->get();
    }
}
