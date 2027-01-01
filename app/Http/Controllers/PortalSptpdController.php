<?php

namespace App\Http\Controllers;

use App\Http\Requests\Portal\StoreSptpdRequest;
use App\Models\AturanJatuhTempo;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\NomorDokumen;
use App\Models\ObjekPajak;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use App\Models\TarifPajak;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PortalSptpdController extends Controller
{
    public function index(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $records = Sptpd::query()
            ->with(['objekPajak', 'periodePajak', 'billing'])
            ->where('wajib_pajak_id', $wajibPajak->id)
            ->latest('id')
            ->paginate(15);

        return view('portal.records', [
            'title' => 'Laporan SPTPD',
            'records' => $records,
            'fields' => ['nomor_sptpd' => 'Nomor SPTPD', 'jenis_laporan' => 'Jenis', 'pajak_terutang' => 'Pajak Terutang', 'status' => 'Status'],
            'detailRoute' => 'portal.sptpd.show',
            'createRoute' => 'portal.sptpd.create',
        ]);
    }

    public function create(Request $request): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);

        $objekPajaks = ObjekPajak::query()
            ->with('jenisPajak')
            ->where('wajib_pajak_id', $wajibPajak->id)
            ->where('status', 'AKTIF')
            ->whereHas('jenisPajak', fn ($query) => $query->where('metode_penetapan', 'SELF'))
            ->orderBy('nama_objek')
            ->get();

        return view('portal.sptpd-create', ['objekPajaks' => $objekPajaks]);
    }

    public function store(StoreSptpdRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();

        [$sptpd] = DB::transaction(function () use ($data, $request, $user): array {
            $wajibPajak = $user->wajibPajak;
            $objekPajak = ObjekPajak::query()
                ->with('jenisPajak')
                ->where('wajib_pajak_id', $wajibPajak?->id ?? 0)
                ->lockForUpdate()
                ->find($data['objek_pajak_id']);

            abort_unless($objekPajak, 404);

            if ($objekPajak->status !== 'AKTIF') {
                throw ValidationException::withMessages(['objek_pajak_id' => 'Objek pajak tidak aktif.']);
            }

            $jenisPajak = $objekPajak->jenisPajak;
            if (! $jenisPajak || $jenisPajak->metode_penetapan !== 'SELF') {
                throw ValidationException::withMessages(['objek_pajak_id' => 'SPTPD hanya tersedia untuk objek dengan metode SELF.']);
            }
            if ($jenisPajak->periode === 'BULANAN' && empty($data['bulan'])) {
                throw ValidationException::withMessages(['bulan' => 'Masa pajak bulanan wajib memilih bulan.']);
            }

            [$kodePeriode, $mulai, $akhir] = $this->period(
                $jenisPajak,
                (int) $data['tahun'],
                isset($data['bulan']) ? (int) $data['bulan'] : null,
            );
            if ($objekPajak->tanggal_mulai && $akhir->lt(Carbon::parse($objekPajak->tanggal_mulai)->startOfDay())) {
                throw ValidationException::withMessages(['objek_pajak_id' => 'Masa pajak tidak boleh mendahului tanggal mulai objek pajak.']);
            }

            $periode = PeriodePajak::query()->firstOrCreate(
                ['jenis_pajak_id' => $jenisPajak->id, 'kode_periode' => $kodePeriode],
                [
                    'tanggal_mulai' => $mulai->toDateString(),
                    'tanggal_akhir' => $akhir->toDateString(),
                    'tanggal_jatuh_tempo' => $this->dueDate($jenisPajak->id, $akhir)->toDateString(),
                    'status' => 'OPEN',
                ],
            );

            if (Sptpd::query()
                ->where('objek_pajak_id', $objekPajak->id)
                ->where('periode_pajak_id', $periode->id)
                ->where('status', '!=', 'DIBATALKAN')
                ->exists()) {
                throw ValidationException::withMessages(['objek_pajak_id' => 'SPTPD untuk objek dan masa pajak ini sudah dilaporkan.']);
            }

            $tarif = TarifPajak::query()
                ->where('jenis_pajak_id', $jenisPajak->id)
                ->whereDate('tanggal_mulai', '<=', today())
                ->where(fn ($query) => $query->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', today()))
                ->latest('tanggal_mulai')
                ->first();
            if (! $tarif) {
                throw ValidationException::withMessages(['tarif' => 'Tarif pajak aktif belum tersedia untuk jenis pajak ini.']);
            }

            $jenisLaporan = $data['jenis_laporan'] ?? 'NORMAL';
            $dasar = $jenisLaporan === 'NIHIL' ? 0.0 : (float) $data['dasar_pengenaan'];
            $pajak = match ($tarif->jenis_tarif) {
                'PERSENTASE' => round($dasar * (float) $tarif->tarif / 100, 2),
                'NOMINAL' => round((float) $tarif->tarif, 2),
                'PER_UNIT' => round($dasar * (float) $tarif->tarif, 2),
                default => throw ValidationException::withMessages(['tarif' => 'Jenis tarif aktif tidak didukung.']),
            };
            $jatuhTempo = $this->dueDate($jenisPajak->id, Carbon::parse($periode->tanggal_akhir));

            $sptpd = Sptpd::query()->create([
                'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
                'objek_pajak_id' => $objekPajak->id,
                'jenis_pajak_id' => $jenisPajak->id,
                'periode_pajak_id' => $periode->id,
                'nomor_sptpd' => $this->nextNumber('SPTPD'),
                'jenis_laporan' => $jenisLaporan,
                'nomor_revisi' => 1,
                'dasar_pengenaan' => $dasar,
                'jenis_tarif_snapshot' => $tarif->jenis_tarif,
                'tarif_snapshot' => $tarif->tarif,
                'pajak_terutang' => $pajak,
                'perhitungan_snapshot' => ['dasar' => $dasar, 'jenis_tarif' => $tarif->jenis_tarif, 'tarif' => (float) $tarif->tarif, 'pajak' => $pajak],
                'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                'dilaporkan_oleh' => $user->id,
                'dilaporkan_via' => 'PORTAL',
                'tanggal_lapor' => now(),
                'status' => 'DILAPORKAN',
            ]);

            $billing = null;
            if ($pajak > 0) {
                $billing = Billing::query()->create([
                    'wajib_pajak_id' => $sptpd->wajib_pajak_id,
                    'objek_pajak_id' => $sptpd->objek_pajak_id,
                    'sptpd_id' => $sptpd->id,
                    'kode_billing' => $this->nextNumber('BILLING', '8'.now()->format('ymd')),
                    'jumlah_pokok' => $pajak,
                    'jumlah_denda' => 0,
                    'jumlah_total' => $pajak,
                    'tanggal_terbit' => now(),
                    'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                    'masa_berlaku' => $jatuhTempo->copy()->addDays(30)->endOfDay(),
                    'status' => 'BELUM_BAYAR',
                    'dibuat_oleh' => $user->id,
                ]);
            }

            AuditLog::query()->create([
                'user_id' => $user->id,
                'nama_user' => $user->name,
                'aktivitas' => 'SPTPD_LAPOR',
                'nama_tabel' => 'sptpds',
                'record_id' => $sptpd->id,
                'data_sesudah' => [
                    'nomor_sptpd' => $sptpd->nomor_sptpd,
                    'objek_pajak_id' => $sptpd->objek_pajak_id,
                    'periode_pajak_id' => $sptpd->periode_pajak_id,
                    'pajak_terutang' => $pajak,
                    'billing_id' => $billing?->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);

            return [$sptpd->load(['objekPajak', 'jenisPajak', 'periodePajak']), $billing];
        }, 3);

        return redirect()->route('portal.sptpd.show', $sptpd)->with('status', 'SPTPD berhasil dilaporkan.');
    }

    public function show(Request $request, Sptpd $sptpd): View
    {
        $wajibPajak = $request->user()->wajibPajak;
        abort_unless($wajibPajak, 403);
        abort_unless((int) $sptpd->wajib_pajak_id === (int) ($wajibPajak->id), 404);
        $sptpd->load(['objekPajak', 'jenisPajak', 'periodePajak', 'billing']);

        return view('portal.show', [
            'title' => 'Detail SPTPD',
            'record' => $sptpd,
            'fields' => ['nomor_sptpd' => 'Nomor SPTPD', 'jenis_laporan' => 'Jenis Laporan', 'dasar_pengenaan' => 'Dasar Pengenaan', 'pajak_terutang' => 'Pajak Terutang', 'status' => 'Status'],
        ]);
    }

    /** @return array{string, Carbon, Carbon} */
    private function period(JenisPajak $jenisPajak, int $year, ?int $month): array
    {
        $isMonthly = $jenisPajak->periode === 'BULANAN' && $month !== null;
        $start = $isMonthly ? Carbon::create($year, $month, 1)->startOfDay() : Carbon::create($year, 1, 1)->startOfDay();
        $end = $isMonthly ? $start->copy()->endOfMonth()->startOfDay() : Carbon::create($year, 12, 31)->startOfDay();

        return [$isMonthly ? $start->format('Y-m') : (string) $year, $start, $end];
    }

    private function dueDate(int $jenisPajakId, Carbon $periodEnd): Carbon
    {
        $rule = AturanJatuhTempo::query()
            ->where('jenis_pajak_id', $jenisPajakId)
            ->whereDate('tanggal_mulai', '<=', today())
            ->where(fn ($query) => $query->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', today()))
            ->latest('tanggal_mulai')
            ->first();

        if (! $rule) {
            return $periodEnd->copy()->addDays(15);
        }

        return match ($rule->tipe_aturan) {
            'HARI_SETELAH_PERIODE' => $periodEnd->copy()->addDays((int) ($rule->jumlah_hari ?? 15)),
            'HARI_SETELAH_TERBIT' => today()->addDays((int) ($rule->jumlah_hari ?? 15)),
            'TANGGAL_TETAP' => today()->addMonthsNoOverflow((int) ($rule->pergeseran_bulan ?? 1))->day(min(
                (int) ($rule->tanggal_jatuh_tempo ?? 15),
                today()->addMonthsNoOverflow((int) ($rule->pergeseran_bulan ?? 1))->daysInMonth,
            )),
            default => $periodEnd->copy()->addDays(15),
        };
    }

    private function nextNumber(string $type, string $prefix = ''): string
    {
        $year = (int) now()->format('Y');
        $number = NomorDokumen::query()->firstOrCreate(
            ['jenis_dokumen' => $type, 'tahun' => $year],
            ['prefix' => $type, 'nomor_terakhir' => 0, 'panjang_nomor' => 6],
        );
        $number = NomorDokumen::query()->whereKey($number->id)->lockForUpdate()->firstOrFail();
        $sequence = (int) $number->nomor_terakhir + 1;
        $number->update(['nomor_terakhir' => $sequence]);

        if ($type === 'BILLING') {
            return $prefix.str_pad((string) $sequence, 8, '0', STR_PAD_LEFT);
        }

        return sprintf('%s/%d/%06d', $type, $year, $sequence);
    }
}
