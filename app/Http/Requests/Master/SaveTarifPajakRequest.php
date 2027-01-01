<?php

namespace App\Http\Requests\Master;

use App\Models\TarifPajak;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveTarifPajakRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jenis_tarif' => Str::upper(trim((string) $this->input('jenis_tarif'))),
            'satuan' => $this->filled('satuan') ? trim((string) $this->input('satuan')) : null,
            'keterangan' => $this->filled('keterangan') ? trim((string) $this->input('keterangan')) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'jenis_pajak_id' => ['required', 'integer', Rule::exists('jenis_pajaks', 'id')],
            'jenis_tarif' => ['required', Rule::in(['PERSENTASE', 'NOMINAL', 'PER_UNIT'])],
            'tarif' => ['required', 'numeric', 'min:0'],
            'satuan' => ['nullable', 'string', 'max:30'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_akhir' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($validator->errors()->any()) {
                return;
            }

            $tarif = $this->route('tarifPajak') ?? $this->route('tarif_pajak');
            $ignoreId = $tarif instanceof TarifPajak ? $tarif->getKey() : null;
            $akhir = $this->input('tanggal_akhir') ?? '9999-12-31';
            $query = TarifPajak::query()
                ->where('jenis_pajak_id', (int) $this->input('jenis_pajak_id'))
                ->where('tanggal_mulai', '<=', $akhir)
                ->where(fn ($builder) => $builder->whereNull('tanggal_akhir')->orWhere('tanggal_akhir', '>=', $this->input('tanggal_mulai')));

            if ($ignoreId !== null) {
                $query->whereKeyNot($ignoreId);
            }

            if ($query->exists()) {
                $message = $ignoreId === null
                    ? 'Sudah ada tarif berlaku untuk jenis pajak ini di rentang tanggal yang sama.'
                    : 'Sudah ada tarif lain yang berlaku di rentang tanggal ini untuk jenis pajak yang sama.';
                $validator->errors()->add('tanggal_mulai', $message);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'jenis_pajak_id.required' => 'Jenis pajak wajib dipilih.',
            'jenis_pajak_id.exists' => 'Jenis pajak tidak ditemukan.',
            'jenis_tarif.required' => 'Jenis tarif wajib dipilih.',
            'jenis_tarif.in' => 'Jenis tarif harus PERSENTASE, NOMINAL, atau PER_UNIT.',
            'tarif.required' => 'Nilai tarif wajib diisi.',
            'tarif.numeric' => 'Nilai tarif harus berupa angka.',
            'tarif.min' => 'Nilai tarif tidak boleh negatif.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_mulai.date' => 'Tanggal mulai tidak valid.',
            'tanggal_akhir.date' => 'Tanggal akhir tidak valid.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_pajak_id' => 'jenis pajak',
            'jenis_tarif' => 'jenis tarif',
            'tarif' => 'nilai tarif',
            'satuan' => 'satuan',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_akhir' => 'tanggal akhir',
            'keterangan' => 'keterangan',
        ];
    }
}
