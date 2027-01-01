<?php

namespace App\Http\Requests\Portal;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSptpdRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->hasRole('WAJIB_PAJAK')
            && $user->wajibPajak()->exists();
    }

    public function rules(): array
    {
        return [
            'objek_pajak_id' => ['required', 'integer', Rule::exists('objek_pajaks', 'id')],
            'tahun' => ['required', 'integer', 'min:2000', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'dasar_pengenaan' => ['required', 'numeric', 'min:0'],
            'jenis_laporan' => ['nullable', Rule::in(['NORMAL', 'NIHIL'])],
        ];
    }
}
