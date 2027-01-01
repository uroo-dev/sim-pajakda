<?php

namespace App\Http\Requests\Master;

use App\Models\AturanJatuhTempo;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveAturanJatuhTempoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->hasRole('SUPER_ADMIN') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $values = ['tipe_aturan' => Str::upper(trim((string) $this->input('tipe_aturan')))];
        if ($values['tipe_aturan'] === 'TANGGAL_TETAP' && ! $this->filled('pergeseran_bulan')) {
            $values['pergeseran_bulan'] = 1;
        }
        $this->merge($values);
    }

    public function rules(): array
    {
        return [
            'jenis_pajak_id' => ['required', 'integer', Rule::exists('jenis_pajaks', 'id')],
            'tipe_aturan' => ['required', Rule::in(['HARI_SETELAH_PERIODE', 'HARI_SETELAH_TERBIT', 'TANGGAL_TETAP'])],
            'jumlah_hari' => ['nullable', 'integer', 'min:1', 'max:365'],
            'tanggal_jatuh_tempo' => ['nullable', 'integer', 'min:1', 'max:31'],
            'pergeseran_bulan' => ['nullable', 'integer', 'min:0', 'max:12'],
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

            $type = $this->input('tipe_aturan');
            if (in_array($type, ['HARI_SETELAH_PERIODE', 'HARI_SETELAH_TERBIT'], true)) {
                if (! $this->filled('jumlah_hari')) {
                    $validator->errors()->add('jumlah_hari', 'Jumlah hari wajib diisi untuk tipe ini.');
                }
                if ($this->filled('tanggal_jatuh_tempo')) {
                    $validator->errors()->add('tanggal_jatuh_tempo', 'Tanggal jatuh tempo tidak dipakai untuk tipe ini.');
                }
            } elseif ($type === 'TANGGAL_TETAP') {
                if (! $this->filled('tanggal_jatuh_tempo')) {
                    $validator->errors()->add('tanggal_jatuh_tempo', 'Tanggal jatuh tempo wajib diisi untuk tipe TANGGAL_TETAP.');
                }
                if ($this->filled('jumlah_hari')) {
                    $validator->errors()->add('jumlah_hari', 'Jumlah hari tidak dipakai untuk tipe TANGGAL_TETAP.');
                }
            }

            if ($validator->errors()->any()) {
                return;
            }

            $aturan = $this->route('aturanJatuhTempo') ?? $this->route('aturan_jatuh_tempo');
            $ignoreId = $aturan instanceof AturanJatuhTempo ? $aturan->getKey() : null;
            $akhir = $this->input('tanggal_akhir') ?? '9999-12-31';
            $query = AturanJatuhTempo::query()
                ->where('jenis_pajak_id', (int) $this->input('jenis_pajak_id'))
                ->where('tanggal_mulai', '<=', $akhir)
                ->where(fn ($builder) => $builder->whereNull('tanggal_akhir')->orWhere('tanggal_akhir', '>=', $this->input('tanggal_mulai')));

            if ($ignoreId !== null) {
                $query->whereKeyNot($ignoreId);
            }

            if ($query->exists()) {
                $message = $ignoreId === null
                    ? 'Sudah ada aturan jatuh tempo berlaku untuk jenis pajak ini di rentang tanggal yang sama.'
                    : 'Sudah ada aturan lain yang berlaku di rentang tanggal ini untuk jenis pajak yang sama.';
                $validator->errors()->add('tanggal_mulai', $message);
            }
        }];
    }

    public function messages(): array
    {
        return [
            'jenis_pajak_id.required' => 'Jenis pajak wajib dipilih.',
            'jenis_pajak_id.exists' => 'Jenis pajak tidak ditemukan.',
            'tipe_aturan.required' => 'Tipe aturan wajib dipilih.',
            'tipe_aturan.in' => 'Tipe aturan tidak valid.',
            'jumlah_hari.integer' => 'Jumlah hari harus berupa angka.',
            'jumlah_hari.min' => 'Jumlah hari minimal 1.',
            'jumlah_hari.max' => 'Jumlah hari maksimal 365.',
            'tanggal_jatuh_tempo.min' => 'Tanggal jatuh tempo minimal 1.',
            'tanggal_jatuh_tempo.max' => 'Tanggal jatuh tempo maksimal 31.',
            'tanggal_mulai.required' => 'Tanggal mulai wajib diisi.',
            'tanggal_akhir.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal mulai.',
        ];
    }

    public function attributes(): array
    {
        return [
            'jenis_pajak_id' => 'jenis pajak',
            'tipe_aturan' => 'tipe aturan',
            'jumlah_hari' => 'jumlah hari',
            'tanggal_jatuh_tempo' => 'tanggal jatuh tempo',
            'pergeseran_bulan' => 'pergeseran bulan',
            'tanggal_mulai' => 'tanggal mulai',
            'tanggal_akhir' => 'tanggal akhir',
        ];
    }
}
