<?php

namespace App\Http\Requests\Role;

use App\Models\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateRolePermissionsRequest extends FormRequest
{
    public const ALLOWED_ROLE_CODES = ['SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK'];

    public const ALLOWED_PERMISSION_CODES = [
        'user.lihat', 'user.kelola', 'role.lihat', 'role.kelola', 'master.kelola', 'audit.lihat',
        'wp.lihat', 'wp.kelola', 'wp.verifikasi', 'op.lihat', 'op.kelola', 'op.verifikasi',
        'sptpd.lihat', 'sptpd.lapor', 'sptpd.betulkan', 'ketetapan.lihat', 'billing.lihat', 'pembayaran.lihat',
    ];

    public function authorize(): bool
    {
        $role = $this->route('role');

        return ($this->user()?->hasRole('SUPER_ADMIN') ?? false)
            && $role instanceof Role
            && in_array($role->kode_role, self::ALLOWED_ROLE_CODES, true);
    }

    public function rules(): array
    {
        return [
            'permission_ids' => ['present', 'array', 'max:100'],
            'permission_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('permissions', 'id')->where(fn ($query) => $query->whereIn('kode_permission', self::ALLOWED_PERMISSION_CODES)),
            ],
        ];
    }
}
