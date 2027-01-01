<?php

namespace App\Http\Requests\Master;

use App\Models\JenisPajak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveJenisPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode_pajak' => Str::upper(trim((string) $this->input('kode_pajak'))),
            'nama_pajak' => trim((string) $this->input('nama_pajak')),
        ]);
    }

    public function rules(): array
    {
        $jenisPajak = $this->route('jenisPajak') ?? $this->route('jenis_pajak');
        $ignoreId = $jenisPajak instanceof JenisPajak ? $jenisPajak->getKey() : null;

        return [
            'kode_pajak' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('jenis_pajaks', 'kode_pajak')->ignore($ignoreId)],
            'nama_pajak' => ['required', 'string', 'max:150'],
            'metode_penetapan' => ['required', Rule::in(['SELF', 'OFFICIAL'])],
            'dasar_pengenaan' => ['nullable', 'string', 'max:500'],
            'periode' => ['required', Rule::in(['BULANAN', 'TAHUNAN', 'INSIDENTAL'])],
        ];
    }

    public function messages(): array
    {
        return [
            'kode_pajak.required' => 'Kode pajak wajib diisi.',
            'kode_pajak.unique' => 'Kode pajak sudah digunakan.',
            'kode_pajak.regex' => 'Kode pajak hanya boleh huruf besar, angka, dash, underscore.',
            'kode_pajak.max' => 'Kode pajak maksimal 30 karakter.',
            'nama_pajak.required' => 'Nama pajak wajib diisi.',
            'nama_pajak.max' => 'Nama pajak maksimal 150 karakter.',
            'metode_penetapan.required' => 'Metode penetapan wajib dipilih.',
            'metode_penetapan.in' => 'Metode penetapan harus SELF atau OFFICIAL.',
            'periode.required' => 'Periode wajib dipilih.',
            'periode.in' => 'Periode harus BULANAN, TAHUNAN, atau INSIDENTAL.',
        ];
    }

    public function attributes(): array
    {
        return [
            'kode_pajak' => 'kode pajak',
            'nama_pajak' => 'nama pajak',
            'metode_penetapan' => 'metode penetapan',
            'dasar_pengenaan' => 'dasar pengenaan',
            'periode' => 'periode',
        ];
    }
}
