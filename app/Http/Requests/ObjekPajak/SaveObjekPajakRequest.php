<?php

namespace App\Http\Requests\ObjekPajak;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveObjekPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $attributes = $this->input('atribut_tambahan');
        if (is_string($attributes)) {
            $decoded = json_decode($attributes, true);
            if (is_array($decoded)) {
                $this->merge(['atribut_tambahan' => $decoded]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'wajib_pajak_id' => ['required', 'integer', Rule::exists('wajib_pajaks', 'id')],
            'jenis_pajak_id' => ['required', 'integer', Rule::exists('jenis_pajaks', 'id')],
            'kelurahan_id' => ['required', 'integer', Rule::exists('kelurahans', 'id')],
            'nama_objek' => ['required', 'string', 'max:200'],
            'alamat_objek' => ['required', 'string', 'max:500'],
            'no_izin' => ['nullable', 'string', 'max:100'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'atribut_tambahan' => ['nullable', 'array'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_berhenti' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }
}
