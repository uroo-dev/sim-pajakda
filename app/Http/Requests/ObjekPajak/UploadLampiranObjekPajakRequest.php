<?php

namespace App\Http\Requests\ObjekPajak;

use Illuminate\Foundation\Http\FormRequest;

class UploadLampiranObjekPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN') ?? false;
    }

    public function rules(): array
    {
        return [
            'jenis_lampiran' => ['required', 'string', 'max:50'],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:5120'],
        ];
    }
}
