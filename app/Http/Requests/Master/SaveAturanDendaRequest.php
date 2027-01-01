<?php

namespace App\Http\Requests\Master;

use App\Models\AturanDenda;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAturanDendaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    public function rules(): array
    {
        return [
            'jenis_pajak_id' => ['required', 'integer', Rule::exists('jenis_pajaks', 'id')],
            'persentase_per_bulan' => ['required', 'numeric', 'min:0', 'max:100'],
            'batas_maksimal_persentase' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'batas_maksimal_nominal' => ['nullable', 'numeric', 'min:0'],
            'masa_tenggang_hari' => ['nullable', 'integer', 'min:0', 'max:365'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->any()) {
                return;
            }

            if ($this->filled('batas_maksimal_persentase') && (float) $this->input('batas_maksimal_persentase') < (float) $this->input('persentase_per_bulan')) {
                $validator->errors()->add('batas_maksimal_persentase', 'Batas maksimal persentase harus >= persentase per bulan.');
            }

            $aturan = $this->route('aturanDenda') ?? $this->route('aturan_denda');
            $ignoreId = $aturan instanceof AturanDenda ? $aturan->getKey() : null;
            $akhir = $this->input('tanggal_akhir') ?? '9999-12-31';
            $query = AturanDenda::query()
                ->where('jenis_pajak_id', (int) $this->input('jenis_pajak_id'))
                ->where('tanggal_mulai', '<=', $akhir)
                ->where(fn ($builder) => $builder->whereNull('tanggal_akhir')->orWhere('tanggal_akhir', '>=', $this->input('tanggal_mulai')));

            if ($ignoreId !== null) {
                $query->whereKeyNot($ignoreId);
            }

            if ($query->exists()) {
                $message = $ignoreId === null
                    ? 'Sudah ada aturan denda berlaku untuk jenis pajak ini di rentang tanggal yang sama.'
                    : 'Sudah ada aturan denda lain yang berlaku di rentang tanggal ini.';
                $validator->errors()->add('tanggal_mulai', $message);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'jenis_pajak_id.required' => 'Jenis pajak wajib dipilih.',
            'jenis_pajak_id.exists' => 'Jenis pajak tidak ditemukan.',
            'persentase_per_bulan.required' => 'Persentase per bulan wajib diisi.',
            'persentase_per_bulan.numeric' => 'Persentase per bulan harus berupa angka.',
            'persentase_per_bulan.min' => 'Persentase per bulan minimal 0.',
            'persentase_per_bulan.max' => 'Persentase per bulan maksimal 100.',
            'batas_maksimal_persentase.max' => 'Batas maksimal persentase maksimal 100.',
            'batas_maksimal_nominal.min' => 'Batas maksimal nominal minimal 0.',
            'masa_tenggang_hari.integer' => 'Masa tenggang harus berupa angka.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_pajak_id' => 'jenis pajak',
            'persentase_per_bulan' => 'persentase per bulan',
            'batas_maksimal_persentase' => 'batas maksimal persentase',
            'batas_maksimal_nominal' => 'batas maksimal nominal',
            'masa_tenggang_hari' => 'masa tenggang (hari)',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_akhir' => 'tanggal akhir',
        ];
    }
}
