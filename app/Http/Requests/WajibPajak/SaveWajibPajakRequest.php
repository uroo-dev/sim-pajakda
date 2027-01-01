<?php

namespace App\Http\Requests\WajibPajak;

use App\Models\WajibPajak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveWajibPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN', 'WAJIB_PAJAK') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jenis_wp' => strtoupper(trim((string) $this->input('jenis_wp'))),
            'nama_wp' => trim((string) $this->input('nama_wp')),
        ]);
    }

    public function rules(): array
    {
        $wp = $this->route('wajibPajak');
        $ignoreId = $wp instanceof WajibPajak ? $wp->id : null;

        return [
            'jenis_wp' => ['required', Rule::in(['ORANG_PRIBADI', 'BADAN'])],
            'kelurahan_id' => ['required', 'integer', Rule::exists('kelurahans', 'id')],
            'nama_wp' => ['required', 'string', 'max:200'],
            'nama_penanggung_jawab' => ['nullable', 'string', 'max:150'],
            'alamat' => ['required', 'string', 'max:500'],
            'kode_pos' => ['nullable', 'string', 'max:10'],
            'no_hp' => ['required', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:150'],
            'nik' => ['nullable', 'digits:16'],
            'nib' => ['nullable', 'string', 'max:50', Rule::unique('wajib_pajaks', 'nib')->ignore($ignoreId)],
            'npwp' => ['nullable', 'string', 'max:30', Rule::unique('wajib_pajaks', 'npwp')->ignore($ignoreId)],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->any()) {
                return;
            }

            $type = $this->string('jenis_wp')->toString();
            $wp = $this->route('wajibPajak');
            $ignoreId = $wp instanceof WajibPajak ? $wp->id : null;

            if ($type === 'ORANG_PRIBADI') {
                if (! $this->filled('nik')) {
                    $validator->errors()->add('nik', 'NIK wajib diisi untuk WP Orang Pribadi.');
                } else {
                    $query = WajibPajak::query()->where('nik_hash', hash('sha256', config('app.key').'::'.$this->input('nik')));
                    if ($ignoreId !== null) {
                        $query->whereKeyNot($ignoreId);
                    }
                    if ($query->exists()) {
                        $validator->errors()->add('nik', 'NIK sudah terdaftar.');
                    }
                }
            }

            if ($type === 'BADAN') {
                if (! $this->filled('nib') && ! $this->filled('npwp')) {
                    $validator->errors()->add('nib', 'Untuk WP Badan, NIB atau NPWP wajib diisi.');
                }
                if (! $this->filled('nama_penanggung_jawab')) {
                    $validator->errors()->add('nama_penanggung_jawab', 'Nama penanggung jawab wajib diisi untuk WP Badan.');
                }
            }
        }];
    }
}
