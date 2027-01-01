<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Portal\StoreSptpdRequest;
use App\Models\AturanJatuhTempo;
use App\Models\AuditLog;
use App\Models\Billing;
use App\Models\JenisPajak;
use App\Models\KetetapanPajak;
use App\Models\ObjekPajak;
use App\Models\PemeriksaanSptpd;
use App\Models\PeriodePajak;
use App\Models\Sptpd;
use App\Models\TarifPajak;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Pelaporan SPTPD (SELF assessment) dan pemeriksaan SPTPD oleh verifikator.
 */
class SptpdController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Sptpd::with(['wajibPajak', 'objekPajak', 'jenisPajak', 'periodePajak', 'billing'])
            ->orderByDesc('created_at');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('objek_pajak_id')) {
            $query->where('objek_pajak_id', (int) $request->objek_pajak_id);
        }
        if ($request->filled('wajib_pajak_id')) {
            $query->where('wajib_pajak_id', (int) $request->wajib_pajak_id);
        }
        if ($request->filled('jenis_pajak_id')) {
            $query->where('jenis_pajak_id', (int) $request->jenis_pajak_id);
        }
        if ($request->filled('periode_pajak_id')) {
            $query->where('periode_pajak_id', (int) $request->periode_pajak_id);
        }

        if ($request->user()->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $request->user()->wajibPajak;
            abort_unless($wajibPajak, 403);
            $query->where('wajib_pajak_id', $wajibPajak->id);
        }

        $perPage = min(max((int) $request->query('per_page', 15), 1), 100);
        $data = $query->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => collect($data->items())->map(fn (Sptpd $sptpd) => $this->formatList($sptpd))->all(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, Sptpd $sptpd): JsonResponse
    {
        if ($request->user()->hasRole('WAJIB_PAJAK')) {
            $wajibPajak = $request->user()->wajibPajak;
            abort_unless($wajibPajak, 403);
            if ((int) $sptpd->wajib_pajak_id !== (int) $wajibPajak->id) {
                return response()->json(['success' => false, 'message' => 'SPTPD tidak ditemukan.'], 404);
            }
        }

        $sptpd->load([
            'wajibPajak',
            'objekPajak',
            'jenisPajak',
            'periodePajak',
            'billing',
            'pembetulan',
            'pemeriksaan.verifikator',
            'pemeriksaan.ketetapan.billing',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->formatDetail($sptpd),
        ]);
    }

    public function store(StoreSptpdRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        [$sptpd, $billing] = DB::transaction(function () use ($data, $request, $user): array {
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

            $isMonthly = $jenisPajak->periode === 'BULANAN' && isset($data['bulan']);
            $mulai = $isMonthly
                ? Carbon::create((int) $data['tahun'], (int) $data['bulan'], 1)->startOfDay()
                : Carbon::create((int) $data['tahun'], 1, 1)->startOfDay();
            $akhir = $isMonthly
                ? $mulai->copy()->endOfMonth()->startOfDay()
                : Carbon::create((int) $data['tahun'], 12, 31)->startOfDay();
            $kodePeriode = $isMonthly ? $mulai->format('Y-m') : (string) $data['tahun'];

            if ($objekPajak->tanggal_mulai && $akhir->lt(Carbon::parse($objekPajak->tanggal_mulai)->startOfDay())) {
                throw ValidationException::withMessages(['objek_pajak_id' => 'Masa pajak tidak boleh mendahului tanggal mulai objek pajak.']);
            }

            $aturanJatuhTempo = AturanJatuhTempo::query()
                ->where('jenis_pajak_id', $jenisPajak->id)
                ->whereDate('tanggal_mulai', '<=', today())
                ->where(fn ($query) => $query->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', today()))
                ->latest('tanggal_mulai')
                ->first();
            $tanggalJatuhTempoPeriode = match ($aturanJatuhTempo?->tipe_aturan) {
                'HARI_SETELAH_PERIODE' => $akhir->copy()->addDays((int) ($aturanJatuhTempo->jumlah_hari ?? 15)),
                'HARI_SETELAH_TERBIT' => today()->addDays((int) ($aturanJatuhTempo->jumlah_hari ?? 15)),
                'TANGGAL_TETAP' => today()->addMonthsNoOverflow((int) ($aturanJatuhTempo->pergeseran_bulan ?? 1))->day(min(
                    (int) ($aturanJatuhTempo->tanggal_jatuh_tempo ?? 15),
                    today()->addMonthsNoOverflow((int) ($aturanJatuhTempo->pergeseran_bulan ?? 1))->daysInMonth,
                )),
                default => $akhir->copy()->addDays(15),
            };
            $periode = PeriodePajak::query()->firstOrCreate(
                ['jenis_pajak_id' => $jenisPajak->id, 'kode_periode' => $kodePeriode],
                [
                    'tanggal_mulai' => $mulai->toDateString(),
                    'tanggal_akhir' => $akhir->toDateString(),
                    'tanggal_jatuh_tempo' => $tanggalJatuhTempoPeriode->toDateString(),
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

            $tarif = $this->tarifAktif($jenisPajak);
            $jenisLaporan = $data['jenis_laporan'] ?? 'NORMAL';
            $dasarPengenaan = $jenisLaporan === 'NIHIL' ? 0.0 : (float) $data['dasar_pengenaan'];
            $pajakTerutang = $this->hitungPajak($dasarPengenaan, $tarif);
            $jatuhTempo = $this->hitungJatuhTempo($jenisPajak, Carbon::parse($periode->tanggal_akhir), now());

            $sptpd = Sptpd::query()->create([
                'wajib_pajak_id' => $objekPajak->wajib_pajak_id,
                'objek_pajak_id' => $objekPajak->id,
                'jenis_pajak_id' => $jenisPajak->id,
                'periode_pajak_id' => $periode->id,
                'nomor_sptpd' => $this->nomorDokumen('SPTPD'),
                'jenis_laporan' => $jenisLaporan,
                'nomor_revisi' => 1,
                'dasar_pengenaan' => $dasarPengenaan,
                'jenis_tarif_snapshot' => $tarif->jenis_tarif,
                'tarif_snapshot' => $tarif->tarif,
                'pajak_terutang' => $pajakTerutang,
                'perhitungan_snapshot' => [
                    'dasar' => $dasarPengenaan,
                    'jenis_tarif' => $tarif->jenis_tarif,
                    'tarif' => (float) $tarif->tarif,
                    'pajak' => $pajakTerutang,
                ],
                'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
                'dilaporkan_oleh' => $user->id,
                'dilaporkan_via' => 'API',
                'tanggal_lapor' => now(),
                'status' => 'DILAPORKAN',
            ]);

            $billing = null;
            if ($pajakTerutang > 0) {
                $billing = Billing::query()->create([
                    'wajib_pajak_id' => $sptpd->wajib_pajak_id,
                    'objek_pajak_id' => $sptpd->objek_pajak_id,
                    'sptpd_id' => $sptpd->id,
                    'kode_billing' => $this->kodeBilling(now()),
                    'jumlah_pokok' => $pajakTerutang,
                    'jumlah_denda' => 0,
                    'jumlah_total' => $pajakTerutang,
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
                    'pajak_terutang' => $pajakTerutang,
                    'billing_id' => $billing?->id,
                ],
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
            ]);

            return [$sptpd->load(['objekPajak', 'jenisPajak', 'periodePajak']), $billing];
        }, 3);

        return response()->json([
            'success' => true,
            'message' => $billing ? 'SPTPD berhasil dilaporkan dan billing dibuat.' : 'SPTPD nihil berhasil dilaporkan.',
            'data' => [
                'id' => $sptpd->id,
                'nomor_sptpd' => $sptpd->nomor_sptpd,
                'status' => $sptpd->status,
                'pajak_terutang' => (float) $sptpd->pajak_terutang,
                'billing' => $billing ? [
                    'id' => $billing->id,
                    'kode_billing' => $billing->kode_billing,
                    'jumlah_total' => (float) $billing->jumlah_total,
                    'status' => $billing->status,
                ] : null,
            ],
        ], 201);
    }

    // --- Logika tarif, jatuh tempo, periode, nomor dokumen, billing ---

    /** Tarif aktif untuk jenis pajak pada tanggal tertentu. */
    private function tarifAktif(JenisPajak $jenisPajak, CarbonInterface|string|null $tanggal = null): TarifPajak
    {
        $tanggal = $tanggal ? substr((string) $tanggal, 0, 10) : now()->toDateString();

        $tarif = TarifPajak::query()
            ->where('jenis_pajak_id', $jenisPajak->id)
            ->whereDate('tanggal_mulai', '<=', $tanggal)
            ->where(function ($q) use ($tanggal) {
                $q->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', $tanggal);
            })
            ->orderByDesc('tanggal_mulai')
            ->first();

        if (! $tarif) {
            throw ValidationException::withMessages([
                'tarif' => "Tarif aktif untuk jenis pajak {$jenisPajak->nama_pajak} pada tanggal {$tanggal} belum diatur.",
            ]);
        }

        return $tarif;
    }

    /** Hitung pajak dari dasar pengenaan dan tarif. */
    private function hitungPajak(float $dasarPengenaan, TarifPajak $tarif): float
    {
        if ($dasarPengenaan < 0) {
            throw ValidationException::withMessages([
                'dasar_pengenaan' => 'Dasar pengenaan tidak boleh negatif.',
            ]);
        }

        return match ($tarif->jenis_tarif) {
            'PERSENTASE' => round($dasarPengenaan * ((float) $tarif->tarif) / 100, 2),
            'NOMINAL' => round((float) $tarif->tarif, 2),
            'PER_UNIT' => round($dasarPengenaan * ((float) $tarif->tarif), 2),
            default => throw ValidationException::withMessages([
                'tarif' => "Jenis tarif '{$tarif->jenis_tarif}' belum didukung.",
            ]),
        };
    }

    /** Hitung tanggal jatuh tempo berdasarkan master Aturan Jatuh Tempo. */
    private function hitungJatuhTempo(
        JenisPajak $jenisPajak,
        ?CarbonInterface $tanggalAkhirPeriode,
        CarbonInterface $tanggalTerbit,
        ?CarbonInterface $acuan = null,
    ): Carbon {
        $acuan = $acuan ? Carbon::parse($acuan) : Carbon::parse($tanggalTerbit);

        $aturan = AturanJatuhTempo::query()
            ->where('jenis_pajak_id', $jenisPajak->id)
            ->whereDate('tanggal_mulai', '<=', $acuan->toDateString())
            ->where(function ($q) use ($acuan) {
                $q->whereNull('tanggal_akhir')->orWhereDate('tanggal_akhir', '>=', $acuan->toDateString());
            })
            ->orderByDesc('tanggal_mulai')
            ->first();

        $terbit = Carbon::parse($tanggalTerbit);

        if (! $aturan) {
            $base = $tanggalAkhirPeriode ? Carbon::parse($tanggalAkhirPeriode) : $terbit->copy();

            return $base->addDays(15);
        }

        return match ($aturan->tipe_aturan) {
            'HARI_SETELAH_PERIODE' => ($tanggalAkhirPeriode
                    ? Carbon::parse($tanggalAkhirPeriode)
                    : $terbit->copy())
                ->addDays((int) ($aturan->jumlah_hari ?? 15)),
            'HARI_SETELAH_TERBIT' => $terbit->copy()->addDays((int) ($aturan->jumlah_hari ?? 15)),
            'TANGGAL_TETAP' => $terbit->copy()
                ->addMonthsNoOverflow((int) ($aturan->pergeseran_bulan ?? 1))
                ->day(min((int) ($aturan->tanggal_jatuh_tempo ?? 15), $terbit->copy()->addMonthsNoOverflow((int) ($aturan->pergeseran_bulan ?? 1))->daysInMonth)),
            default => $terbit->copy()->addDays((int) ($aturan->jumlah_hari ?? 15)),
        };
    }

    /** Mencari atau membuat periode pajak (bulanan / tahunan) untuk jenis pajak. */
    private function cariAtauBuatPeriode(JenisPajak $jenisPajak, int $tahun, ?int $bulan = null): PeriodePajak
    {
        $bulanan = $jenisPajak->periode === 'BULANAN';

        if ($bulanan && $bulan !== null) {
            $kode = sprintf('%04d-%02d', $tahun, $bulan);
            $mulai = Carbon::create($tahun, $bulan, 1)->startOfDay();
            $akhir = $mulai->copy()->endOfMonth()->startOfDay();
        } else {
            $kode = sprintf('%04d', $tahun);
            $mulai = Carbon::create($tahun, 1, 1)->startOfDay();
            $akhir = Carbon::create($tahun, 12, 31)->startOfDay();
        }

        $existing = PeriodePajak::where('jenis_pajak_id', $jenisPajak->id)
            ->where('kode_periode', $kode)
            ->first();

        if ($existing) {
            return $existing;
        }

        $jatuhTempo = $this->hitungJatuhTempo($jenisPajak, $akhir, $akhir);

        return PeriodePajak::create([
            'jenis_pajak_id' => $jenisPajak->id,
            'kode_periode' => $kode,
            'tanggal_mulai' => $mulai->toDateString(),
            'tanggal_akhir' => $akhir->toDateString(),
            'tanggal_jatuh_tempo' => $jatuhTempo->toDateString(),
            'status' => 'OPEN',
        ]);
    }

    /** Nomor urut berikutnya untuk jenis dokumen + tahun tertentu. */
    private function nextSeq(string $jenisDokumen, ?int $tahun = null): int
    {
        $tahun ??= (int) now()->format('Y');

        return DB::transaction(function () use ($jenisDokumen, $tahun): int {
            DB::table('nomor_dokumens')->insertOrIgnore([
                'jenis_dokumen' => $jenisDokumen,
                'tahun' => $tahun,
                'prefix' => $jenisDokumen,
                'nomor_terakhir' => 0,
                'panjang_nomor' => 6,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $row = DB::table('nomor_dokumens')
                ->where('jenis_dokumen', $jenisDokumen)
                ->where('tahun', $tahun)
                ->lockForUpdate()
                ->first();

            $next = ((int) $row->nomor_terakhir) + 1;

            DB::table('nomor_dokumens')
                ->where('id', $row->id)
                ->update(['nomor_terakhir' => $next, 'updated_at' => now()]);

            return $next;
        }, 3);
    }

    /** Format umum: PREFIX/TAHUN/000001 (SPTPD, SKPD, STPD, PDT, TRX, STS). */
    private function nomorDokumen(string $prefix, ?int $tahun = null): string
    {
        $tahun ??= (int) now()->format('Y');
        $seq = $this->nextSeq($prefix, $tahun);

        return sprintf('%s/%d/%06d', $prefix, $tahun, $seq);
    }

    /** Kode billing 15 digit: 8 + yymmdd (6 digit) + urut 8 digit. */
    private function kodeBilling(?CarbonInterface $tanggal = null): string
    {
        $tanggal ??= now();
        $seq = $this->nextSeq('BILLING', (int) $tanggal->format('Y'));

        return sprintf('8%s%08d', $tanggal->format('ymd'), $seq);
    }

    private function buatBillingDariSptpd(Sptpd $sptpd, ?int $userId = null): Billing
    {
        if (Billing::where('sptpd_id', $sptpd->id)->exists()) {
            throw ValidationException::withMessages(['billing' => 'Billing untuk SPTPD ini sudah ada.']);
        }

        return $this->buatBilling([
            'wajib_pajak_id' => $sptpd->wajib_pajak_id,
            'objek_pajak_id' => $sptpd->objek_pajak_id,
            'sptpd_id' => $sptpd->id,
            'jumlah_pokok' => (float) $sptpd->pajak_terutang,
            'tanggal_jatuh_tempo' => $sptpd->tanggal_jatuh_tempo,
            'dibuat_oleh' => $userId,
        ]);
    }

    private function buatBillingDariKetetapan(KetetapanPajak $ketetapan, ?int $userId = null): Billing
    {
        if (Billing::where('ketetapan_pajak_id', $ketetapan->id)->exists()) {
            throw ValidationException::withMessages(['billing' => 'Billing untuk ketetapan ini sudah ada.']);
        }

        return $this->buatBilling([
            'wajib_pajak_id' => $ketetapan->wajib_pajak_id,
            'objek_pajak_id' => $ketetapan->objek_pajak_id,
            'ketetapan_pajak_id' => $ketetapan->id,
            'jumlah_pokok' => (float) $ketetapan->total_ketetapan,
            'tanggal_jatuh_tempo' => $ketetapan->tanggal_jatuh_tempo,
            'dibuat_oleh' => $userId,
        ]);
    }

    private function buatBilling(array $data): Billing
    {
        $tanggalTerbit = now();
        $pokok = round((float) $data['jumlah_pokok'], 2);
        $denda = round((float) ($data['jumlah_awal_denda'] ?? 0), 2);
        $jatuhTempo = $data['tanggal_jatuh_tempo'];

        return Billing::create([
            'wajib_pajak_id' => $data['wajib_pajak_id'],
            'objek_pajak_id' => $data['objek_pajak_id'],
            'sptpd_id' => $data['sptpd_id'] ?? null,
            'ketetapan_pajak_id' => $data['ketetapan_pajak_id'] ?? null,
            'stpd_id' => $data['stpd_id'] ?? null,
            'kode_billing' => $this->kodeBilling($tanggalTerbit),
            'jumlah_pokok' => $pokok,
            'jumlah_denda' => $denda,
            'jumlah_total' => round($pokok + $denda, 2),
            'tanggal_terbit' => $tanggalTerbit,
            'tanggal_jatuh_tempo' => $jatuhTempo,
            'masa_berlaku' => $jatuhTempo ? Carbon::parse($jatuhTempo)->addDays(30)->endOfDay() : null,
            'status' => 'BELUM_BAYAR',
            'dibuat_oleh' => $data['dibuat_oleh'] ?? null,
        ]);
    }

    // --- Formatters ---

    private function formatList(Sptpd $sptpd): array
    {
        return [
            'id' => $sptpd->id,
            'nomor_sptpd' => $sptpd->nomor_sptpd,
            'jenis_laporan' => $sptpd->jenis_laporan,
            'nomor_revisi' => $sptpd->nomor_revisi,
            'status' => $sptpd->status,
            'dasar_pengenaan' => (float) $sptpd->dasar_pengenaan,
            'tarif_snapshot' => (float) $sptpd->tarif_snapshot,
            'jenis_tarif_snapshot' => $sptpd->jenis_tarif_snapshot,
            'pajak_terutang' => (float) $sptpd->pajak_terutang,
            'tanggal_lapor' => $sptpd->tanggal_lapor?->toIso8601String(),
            'tanggal_jatuh_tempo' => $sptpd->tanggal_jatuh_tempo?->toDateString(),
            'wajib_pajak' => $sptpd->wajibPajak ? [
                'id' => $sptpd->wajibPajak->id,
                'npwpd' => $sptpd->wajibPajak->npwpd,
                'nama_wp' => $sptpd->wajibPajak->nama_wp,
            ] : null,
            'objek_pajak' => $sptpd->objekPajak ? [
                'id' => $sptpd->objekPajak->id,
                'nopd' => $sptpd->objekPajak->nopd,
                'nama_objek' => $sptpd->objekPajak->nama_objek,
            ] : null,
            'jenis_pajak' => $sptpd->jenisPajak ? [
                'id' => $sptpd->jenisPajak->id,
                'kode_pajak' => $sptpd->jenisPajak->kode_pajak,
                'nama_pajak' => $sptpd->jenisPajak->nama_pajak,
            ] : null,
            'periode_pajak' => $sptpd->periodePajak ? [
                'id' => $sptpd->periodePajak->id,
                'kode_periode' => $sptpd->periodePajak->kode_periode,
                'tanggal_mulai' => $sptpd->periodePajak->tanggal_mulai?->toDateString(),
                'tanggal_akhir' => $sptpd->periodePajak->tanggal_akhir?->toDateString(),
            ] : null,
            'billing' => $sptpd->billing ? [
                'id' => $sptpd->billing->id,
                'kode_billing' => $sptpd->billing->kode_billing,
                'jumlah_total' => (float) $sptpd->billing->jumlah_total,
                'status' => $sptpd->billing->status,
            ] : null,
        ];
    }

    private function formatDetail(Sptpd $sptpd): array
    {
        return [
            'id' => $sptpd->id,
            'nomor_sptpd' => $sptpd->nomor_sptpd,
            'jenis_laporan' => $sptpd->jenis_laporan,
            'sptpd_sebelumnya_id' => $sptpd->sptpd_sebelumnya_id,
            'nomor_revisi' => $sptpd->nomor_revisi,
            'dasar_pengenaan' => (float) $sptpd->dasar_pengenaan,
            'jenis_tarif_snapshot' => $sptpd->jenis_tarif_snapshot,
            'tarif_snapshot' => (float) $sptpd->tarif_snapshot,
            'pajak_terutang' => (float) $sptpd->pajak_terutang,
            'perhitungan_snapshot' => $sptpd->perhitungan_snapshot,
            'tanggal_lapor' => $sptpd->tanggal_lapor?->toIso8601String(),
            'tanggal_jatuh_tempo' => $sptpd->tanggal_jatuh_tempo?->toDateString(),
            'status' => $sptpd->status,
            'aturan_perhitungan_id' => $sptpd->aturan_perhitungan_id,
            'wajib_pajak' => $sptpd->wajibPajak ? [
                'id' => $sptpd->wajibPajak->id,
                'npwpd' => $sptpd->wajibPajak->npwpd,
                'nama_wp' => $sptpd->wajibPajak->nama_wp,
            ] : null,
            'objek_pajak' => $sptpd->objekPajak ? [
                'id' => $sptpd->objekPajak->id,
                'nopd' => $sptpd->objekPajak->nopd,
                'nama_objek' => $sptpd->objekPajak->nama_objek,
                'status' => $sptpd->objekPajak->status,
            ] : null,
            'jenis_pajak' => $sptpd->jenisPajak ? [
                'id' => $sptpd->jenisPajak->id,
                'kode_pajak' => $sptpd->jenisPajak->kode_pajak,
                'nama_pajak' => $sptpd->jenisPajak->nama_pajak,
                'metode_penetapan' => $sptpd->jenisPajak->metode_penetapan,
                'periode' => $sptpd->jenisPajak->periode,
            ] : null,
            'periode_pajak' => $sptpd->periodePajak ? [
                'id' => $sptpd->periodePajak->id,
                'kode_periode' => $sptpd->periodePajak->kode_periode,
                'tanggal_mulai' => $sptpd->periodePajak->tanggal_mulai?->toDateString(),
                'tanggal_akhir' => $sptpd->periodePajak->tanggal_akhir?->toDateString(),
            ] : null,
            'billing' => $sptpd->billing ? $this->formatBilling($sptpd->billing) : null,
            'pembetulan' => $sptpd->pembetulan->map(fn (Sptpd $p) => [
                'id' => $p->id,
                'nomor_sptpd' => $p->nomor_sptpd,
                'nomor_revisi' => $p->nomor_revisi,
                'jenis_laporan' => $p->jenis_laporan,
                'status' => $p->status,
                'pajak_terutang' => (float) $p->pajak_terutang,
                'tanggal_lapor' => $p->tanggal_lapor?->toIso8601String(),
            ])->all(),
            'pemeriksaan' => $sptpd->pemeriksaan->map(fn (PemeriksaanSptpd $m) => [
                'id' => $m->id,
                'hasil_pemeriksaan' => $m->hasil_pemeriksaan,
                'pajak_seharusnya' => (float) $m->pajak_seharusnya,
                'selisih' => (float) $m->selisih,
                'catatan' => $m->catatan,
                'tanggal_pemeriksaan' => $m->tanggal_pemeriksaan?->toIso8601String(),
                'verifikator' => $m->verifikator ? [
                    'id' => $m->verifikator->id,
                    'name' => $m->verifikator->name,
                ] : null,
                'ketetapan' => $m->ketetapan ? $this->formatKetetapan($m->ketetapan) : null,
            ])->all(),
        ];
    }

    private function formatBilling(Billing $billing): array
    {
        return [
            'id' => $billing->id,
            'kode_billing' => $billing->kode_billing,
            'jumlah_pokok' => (float) $billing->jumlah_pokok,
            'jumlah_denda' => (float) $billing->jumlah_denda,
            'jumlah_total' => (float) $billing->jumlah_total,
            'tanggal_terbit' => $billing->tanggal_terbit?->toIso8601String(),
            'tanggal_jatuh_tempo' => $billing->tanggal_jatuh_tempo?->toDateString(),
            'status' => $billing->status,
        ];
    }

    private function formatKetetapan(KetetapanPajak $ketetapan): array
    {
        return [
            'id' => $ketetapan->id,
            'nomor_ketetapan' => $ketetapan->nomor_ketetapan,
            'jenis_ketetapan' => $ketetapan->jenis_ketetapan,
            'status' => $ketetapan->status,
            'wajib_pajak_id' => $ketetapan->wajib_pajak_id,
            'objek_pajak_id' => $ketetapan->objek_pajak_id,
            'jenis_pajak_id' => $ketetapan->jenis_pajak_id,
            'periode_pajak_id' => $ketetapan->periode_pajak_id,
            'pemeriksaan_sptpd_id' => $ketetapan->pemeriksaan_sptpd_id,
            'dasar_pengenaan' => (float) $ketetapan->dasar_pengenaan,
            'jenis_tarif_snapshot' => $ketetapan->jenis_tarif_snapshot,
            'tarif_snapshot' => (float) $ketetapan->tarif_snapshot,
            'pajak_pokok' => (float) $ketetapan->pajak_pokok,
            'total_ketetapan' => (float) $ketetapan->total_ketetapan,
            'perhitungan_snapshot' => $ketetapan->perhitungan_snapshot,
            'tanggal_ketetapan' => $ketetapan->tanggal_ketetapan?->toDateString(),
            'tanggal_jatuh_tempo' => $ketetapan->tanggal_jatuh_tempo?->toDateString(),
            'ditetapkan_oleh' => $ketetapan->ditetapkan_oleh,
            'billing' => $ketetapan->relationLoaded('billing') && $ketetapan->billing
                ? $this->formatBilling($ketetapan->billing)
                : null,
        ];
    }
}
