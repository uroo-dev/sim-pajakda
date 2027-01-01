<?php

namespace App\Http\Requests\Master;

use App\Models\Kelurahan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveKelurahanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_kelurahan' => trim((string) $this->input('kode_kelurahan')),
            'nama_kelurahan' => trim((string) $this->input('nama_kelurahan')),
        ]);
    }

    public function rules(): array
    {
        $kelurahan = $this->route('kelurahan');
        $ignoreId = $kelurahan instanceof Kelurahan ? $kelurahan->getKey() : null;

        return [
            'kecamatan_id' => ['required', 'integer', Rule::exists('kecamatans', 'id')],
            'kode_kelurahan' => ['required', 'string', 'max:20', Rule::unique('kelurahans', 'kode_kelurahan')->ignore($ignoreId)],
            'nama_kelurahan' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'kecamatan_id.required' => 'Kecamatan wajib dipilih.',
            'kecamatan_id.exists' => 'Kecamatan tidak ditemukan.',
            'kode_kelurahan.required' => 'Kode kelurahan wajib diisi.',
            'kode_kelurahan.unique' => 'Kode kelurahan sudah digunakan.',
            'kode_kelurahan.max' => 'Kode kelurahan maksimal 20 karakter.',
            'nama_kelurahan.required' => 'Nama kelurahan wajib diisi.',
            'nama_kelurahan.max' => 'Nama kelurahan maksimal 100 karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kecamatan_id' => 'kecamatan',
            'kode_kelurahan' => 'kode kelurahan',
            'nama_kelurahan' => 'nama kelurahan',
        ];
    }
}
