<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\UpdatePasswordRequest;
use App\Http\Requests\Auth\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route($this->routeForRole(Auth::user()));
        }

        return view('auth.login');
    }

    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = User::with('role')->where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            $this->recordAudit(
                'LOGIN_GAGAL',
                'users',
                $user?->id,
                null,
                ['email' => $data['email'], 'channel' => 'web'],
                $user?->id,
            );

            return back()
                ->withErrors(['email' => 'Email atau password tidak valid.'])
                ->withInput($request->only('email'));
        }

        if ($user->status !== 'AKTIF' || ! $user->role_id) {
            $this->recordAudit(
                'LOGIN_BLOKIR_NONAKTIF',
                'users',
                $user->id,
                null,
                ['email' => $user->email, 'status' => $user->status, 'channel' => 'web'],
                $user->id,
            );

            return back()
                ->withErrors(['email' => 'Akun tidak aktif atau belum memiliki role.'])
                ->withInput($request->only('email'));
        }

        if (! $user->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK')) {
            $this->recordAudit(
                'LOGIN_BLOKIR_ROLE',
                'users',
                $user->id,
                null,
                ['email' => $user->email, 'role' => $user->role->kode_role, 'channel' => 'web'],
                $user->id,
            );

            return back()
                ->withErrors(['email' => 'Role akun tidak diizinkan untuk masuk.'])
                ->withInput($request->only('email'));
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->update(['last_login_at' => now()]);

        $this->recordAudit(
            'LOGIN_SUKSES',
            'users',
            $user->id,
            null,
            ['email' => $user->email, 'channel' => 'web'],
            $user->id,
        );

        return redirect()->route($this->routeForRole($user));
    }

    public function profile(Request $request): View
    {
        $user = $request->user()->load('role');

        return view('auth.profile', ['user' => $user]);
    }

    public function updateProfile(UpdateProfileRequest $request): RedirectResponse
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

        return redirect()->route('profile')->with('status', 'Profil berhasil diperbarui.');
    }

    public function updatePassword(UpdatePasswordRequest $request): RedirectResponse
    {
        $user = $request->user();
        DB::transaction(function () use ($user, $request): void {
            $user->password = $request->validated('password');
            $user->save();
            $user->tokens()->delete();
            $this->recordAudit('PASSWORD_UPDATE', 'users', $user->id, null, null, $user->id);
        }, 3);

        return redirect()->route('profile')->with('status', 'Kata sandi berhasil diperbarui.');
    }

    public function logout(Request $request): RedirectResponse
    {
        $actorId = $request->user()->id;

        $this->recordAudit('LOGOUT', 'users', $actorId, null, ['channel' => 'web'], $actorId);

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with('status', 'Berhasil logout.');
    }

    private function routeForRole(User $user): string
    {
        if ($user->hasRole('WAJIB_PAJAK')) {
            return 'portal.dashboard';
        }

        if ($user->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN')) {
            return 'dashboard';
        }

        return 'profile';
    }
}
