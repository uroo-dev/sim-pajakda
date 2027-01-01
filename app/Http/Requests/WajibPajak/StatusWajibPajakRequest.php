<?php

namespace App\Http\Requests\WajibPajak;

use Illuminate\Foundation\Http\FormRequest;

class StatusWajibPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN', 'PETUGAS_PENDAFTARAN') ?? false;
    }

    public function rules(): array
    {
        $requiresReason = in_array($this->route()->getActionMethod(), ['reject', 'nonaktif'], true);

        return ['alasan' => [$requiresReason ? 'required' : 'nullable', 'string', 'max:500']];
    }
}
