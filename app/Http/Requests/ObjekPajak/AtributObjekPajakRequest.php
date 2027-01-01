<?php

namespace App\Http\Requests\ObjekPajak;

use Illuminate\Foundation\Http\FormRequest;

class AtributObjekPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN') ?? false;
    }

    public function rules(): array
    {
        return ['jenis_pajak_id' => ['required', 'integer', 'exists:jenis_pajaks,id']];
    }
}
