<?php

namespace App\Http\Requests\WajibPajak;

use Illuminate\Foundation\Http\FormRequest;

class UploadLampiranWajibPajakRequest extends FormRequest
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
