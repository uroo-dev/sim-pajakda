<?php

namespace App\Http\Requests\Master;

use App\Models\Kecamatan;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveKecamatanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_kecamatan' => trim((string) $this->input('kode_kecamatan')),
            'nama_kecamatan' => trim((string) $this->input('nama_kecamatan')),
        ]);
    }

    public function rules(): array
    {
        $kecamatan = $this->route('kecamatan');
        $ignoreId = $kecamatan instanceof Kecamatan ? $kecamatan->getKey() : null;

        return [
            'kode_kecamatan' => ['required', 'string', 'max:20', Rule::unique('kecamatans', 'kode_kecamatan')->ignore($ignoreId)],
            'nama_kecamatan' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_kecamatan.required' => 'Kode kecamatan wajib diisi.',
            'kode_kecamatan.unique' => 'Kode kecamatan sudah digunakan.',
            'kode_kecamatan.max' => 'Kode kecamatan maksimal 20 karakter.',
            'nama_kecamatan.required' => 'Nama kecamatan wajib diisi.',
            'nama_kecamatan.max' => 'Nama kecamatan maksimal 100 karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['kode_kecamatan' => 'kode kecamatan', 'nama_kecamatan' => 'nama kecamatan'];
    }
}
