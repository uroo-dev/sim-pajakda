<?php

namespace App\Http\Requests\Master;

use App\Models\TargetPajak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveTargetPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->filled('kode_periode') && $this->filled('tahun')) {
            $year = trim((string) $this->input('tahun'));
            $month = $this->filled('bulan') ? str_pad((string) $this->input('bulan'), 2, '0', STR_PAD_LEFT) : null;
            $this->merge(['kode_periode' => $month === null ? $year : "{$year}-{$month}"]);
        }

        if ($this->filled('kode_periode')) {
            $this->merge(['kode_periode' => trim((string) $this->input('kode_periode'))]);
        }
    }

    public function rules(): array
    {
        $target = $this->route('targetPajak') ?? $this->route('target_pajak');
        $ignoreId = $target instanceof TargetPajak ? $target->getKey() : null;

        return [
            'jenis_pajak_id' => ['required', 'integer', Rule::exists('jenis_pajaks', 'id')],
            'kode_periode' => [
                'required',
                'string',
                'regex:/^\d{4}(-(0[1-9]|1[0-2]))?$/',
                Rule::unique('target_pajaks', 'kode_periode')
                    ->where(fn ($query) => $query->where('jenis_pajak_id', (int) $this->input('jenis_pajak_id')))
                    ->ignore($ignoreId),
            ],
            'target' => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'jenis_pajak_id.required' => 'Jenis pajak wajib dipilih.',
            'jenis_pajak_id.exists' => 'Jenis pajak tidak ditemukan.',
            'kode_periode.required' => 'Periode wajib diisi.',
            'kode_periode.regex' => 'Format periode harus YYYY atau YYYY-MM (mis. 2026 atau 2026-01).',
            'kode_periode.unique' => 'Target untuk jenis pajak dan periode ini sudah ada.',
            'target.required' => 'Nilai target wajib diisi.',
            'target.numeric' => 'Nilai target harus berupa angka.',
            'target.min' => 'Nilai target tidak boleh negatif.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_pajak_id' => 'jenis pajak',
            'kode_periode' => 'periode',
            'target' => 'nilai target',
        ];
    }
}
