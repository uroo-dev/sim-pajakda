<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObjekPajak\SaveObjekPajakRequest;
use App\Http\Requests\ObjekPajak\StatusObjekPajakRequest;
use App\Http\Requests\ObjekPajak\UploadLampiranObjekPajakRequest;
use App\Models\JenisPajak;
use App\Models\Kelurahan;
use App\Models\LampiranObjekPajak;
use App\Models\NomorDokumen;
use App\Models\ObjekPajak;
use App\Models\RiwayatStatusObjekPajak;
use App\Models\WajibPajak;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ObjekPajakController extends Controller
{
    public function index(Request $request): View
    {
        $objekPajaks = ObjekPajak::query()
            ->with(['wajibPajak', 'jenisPajak', 'kelurahan.kecamatan'])
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('objek-pajak.index', ['objekPajaks' => $objekPajaks]);
    }

    public function create(): View
    {
        return view('objek-pajak.form', [
            'wajibPajaks' => WajibPajak::query()->where('status', 'AKTIF')->orderBy('nama_wp')->get(),
            'jenisPajaks' => JenisPajak::query()->where('status', true)->orderBy('nama_pajak')->get(),
            'kelurahans' => Kelurahan::query()->with('kecamatan')->orderBy('nama_kelurahan')->get(),
        ]);
    }

    public function store(SaveObjekPajakRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $objekPajak = DB::transaction(function () use ($data, $request): ObjekPajak {
            $objekPajak = ObjekPajak::query()->create($data + [
                'dibuat_oleh' => $request->user()->id,
                'nopd' => null,
                'status' => 'DRAFT',
                'tanggal_pendaftaran' => now(),
            ]);
            $this->recordStatus($objekPajak, null, 'DRAFT', null, $request->user()->id);
            $this->recordAudit('OP_CREATE', 'objek_pajaks', $objekPajak->id, null, ['nama_objek' => $objekPajak->nama_objek]);

            return $objekPajak;
        });

        return redirect()->route('objek-pajak.show', $objekPajak)->with('status', 'Objek Pajak berhasil didaftarkan.');
    }

    public function show(ObjekPajak $objekPajak): View
    {
        $objekPajak->load(['wajibPajak', 'jenisPajak', 'kelurahan.kecamatan', 'lampiran', 'riwayatStatus.pengubah']);

        return view('objek-pajak.show', ['objekPajak' => $objekPajak]);
    }

    public function edit(ObjekPajak $objekPajak): View
    {
        abort_unless(in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true), 403);

        return view('objek-pajak.form', [
            'objekPajak' => $objekPajak,
            'wajibPajaks' => WajibPajak::query()->where('status', 'AKTIF')->orderBy('nama_wp')->get(),
            'jenisPajaks' => JenisPajak::query()->where('status', true)->orderBy('nama_pajak')->get(),
            'kelurahans' => Kelurahan::query()->with('kecamatan')->orderBy('nama_kelurahan')->get(),
        ]);
    }

    public function update(SaveObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless(in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true), 403);
        $before = ['nama_objek' => $objekPajak->nama_objek, 'status' => $objekPajak->status];
        $objekPajak->update($request->validated());
        $this->recordAudit('OP_UPDATE', 'objek_pajaks', $objekPajak->id, $before, ['nama_objek' => $objekPajak->nama_objek]);

        return redirect()->route('objek-pajak.show', $objekPajak)->with('status', 'Data Objek Pajak berhasil diperbarui.');
    }

    public function destroy(ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless($objekPajak->status === 'DRAFT', 403);
        $lampiranPaths = LampiranObjekPajak::query()->where('objek_pajak_id', $objekPajak->id)->pluck('path_file')->all();
        $objekPajak->delete();
        foreach ($lampiranPaths as $path) {
            Storage::disk('local')->delete($path);
        }
        $this->recordAudit('OP_DELETE', 'objek_pajaks', $objekPajak->id, ['nama_objek' => $objekPajak->nama_objek]);

        return redirect()->route('objek-pajak.index')->with('status', 'Objek Pajak dihapus.');
    }

    public function submit(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless(in_array($objekPajak->status, ['DRAFT', 'DITOLAK'], true), 422);
        $this->changeStatus($objekPajak, 'MENUNGGU_VERIFIKASI', null, $request->user()->id, 'OP_SUBMIT');

        return back()->with('status', 'Objek Pajak diajukan untuk verifikasi.');
    }

    public function verify(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless(in_array($objekPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true), 422);
        abort_unless($objekPajak->wajibPajak()->where('status', 'AKTIF')->exists(), 422, 'Wajib Pajak harus aktif sebelum Objek Pajak diverifikasi.');

        DB::transaction(function () use ($request, $objekPajak): void {
            $beforeStatus = $objekPajak->status;
            $objekPajak->update([
                'status' => 'AKTIF',
                'nopd' => $objekPajak->nopd ?: $this->nextDocumentNumber('NOPD'),
                'diverifikasi_oleh' => $request->user()->id,
                'tanggal_verifikasi' => now(),
                'alasan_penolakan' => null,
            ]);
            $this->recordStatus($objekPajak, $beforeStatus, 'AKTIF', null, $request->user()->id);
            $this->recordAudit('OP_VERIFIKASI', 'objek_pajaks', $objekPajak->id, ['status' => $beforeStatus], ['status' => 'AKTIF', 'nopd' => $objekPajak->nopd]);
        });

        return back()->with('status', 'Objek Pajak diverifikasi dan NOPD diterbitkan.');
    }

    public function reject(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless(in_array($objekPajak->status, ['DRAFT', 'MENUNGGU_VERIFIKASI'], true), 422);
        $this->changeStatus($objekPajak, 'DITOLAK', $request->validated('alasan'), $request->user()->id, 'OP_REJECT');

        return back()->with('status', 'Pendaftaran Objek Pajak ditolak.');
    }

    public function nonaktif(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless($objekPajak->status === 'AKTIF', 422);
        $objekPajak->update(['status' => 'NONAKTIF', 'alasan_nonaktif' => $request->validated('alasan'), 'tanggal_berhenti' => today()]);
        $this->recordStatus($objekPajak, 'AKTIF', 'NONAKTIF', $request->validated('alasan'), $request->user()->id);
        $this->recordAudit('OP_NONAKTIF', 'objek_pajaks', $objekPajak->id, ['status' => 'AKTIF'], ['status' => 'NONAKTIF']);

        return back()->with('status', 'Objek Pajak dinonaktifkan.');
    }

    public function aktifkan(StatusObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        abort_unless($objekPajak->status === 'NONAKTIF', 422);
        $this->changeStatus($objekPajak, 'AKTIF', null, $request->user()->id, 'OP_AKTIFKAN');

        return back()->with('status', 'Objek Pajak diaktifkan kembali.');
    }

    public function uploadLampiran(UploadLampiranObjekPajakRequest $request, ObjekPajak $objekPajak): RedirectResponse
    {
        $file = $request->file('file');
        $path = $file->store("lampiran_objek_pajak/{$objekPajak->id}", 'local');
        $lampiran = LampiranObjekPajak::query()->create([
            'objek_pajak_id' => $objekPajak->id,
            'uploaded_by' => $request->user()->id,
            'jenis_lampiran' => $request->validated('jenis_lampiran'),
            'nama_file' => basename(str_replace('\\\\', '/', $file->getClientOriginalName())),
            'path_file' => $path,
            'mime_type' => $file->getMimeType(),
            'ukuran_file' => $file->getSize(),
        ]);
        $this->recordAudit('OP_LAMPIRAN_UPLOAD', 'lampiran_objek_pajaks', $lampiran->id, null, ['objek_pajak_id' => $objekPajak->id]);

        return back()->with('status', 'Lampiran berhasil diunggah.');
    }

    public function deleteLampiran(ObjekPajak $objekPajak, LampiranObjekPajak $lampiran): RedirectResponse
    {
        abort_unless((int) $lampiran->objek_pajak_id === (int) $objekPajak->id, 404);
        Storage::disk('local')->delete($lampiran->path_file);
        $lampiran->delete();
        $this->recordAudit('OP_LAMPIRAN_DELETE', 'lampiran_objek_pajaks', $lampiran->id);

        return back()->with('status', 'Lampiran berhasil dihapus.');
    }

    private function changeStatus(ObjekPajak $objekPajak, string $status, ?string $reason, int $actorId, string $activity): void
    {
        DB::transaction(function () use ($objekPajak, $status, $reason, $actorId, $activity): void {
            $before = $objekPajak->status;
            $values = ['status' => $status, 'alasan_penolakan' => $status === 'DITOLAK' ? $reason : null];
            if ($status === 'AKTIF') {
                $values['alasan_nonaktif'] = null;
                $values['tanggal_berhenti'] = null;
            }
            $objekPajak->update($values);
            $this->recordStatus($objekPajak, $before, $status, $reason, $actorId);
            $this->recordAudit($activity, 'objek_pajaks', $objekPajak->id, ['status' => $before], ['status' => $status]);
        });
    }

    private function recordStatus(ObjekPajak $objekPajak, ?string $before, string $after, ?string $reason, int $actorId): void
    {
        RiwayatStatusObjekPajak::query()->create([
            'objek_pajak_id' => $objekPajak->id,
            'diubah_oleh' => $actorId,
            'status_sebelumnya' => $before,
            'status_baru' => $after,
            'alasan' => $reason,
        ]);
    }

    private function nextDocumentNumber(string $type): string
    {
        $year = (int) now()->format('Y');
        $number = NomorDokumen::query()->firstOrCreate(
            ['jenis_dokumen' => $type, 'tahun' => $year],
            ['prefix' => $type, 'nomor_terakhir' => 0, 'panjang_nomor' => 6],
        );
        $number = NomorDokumen::query()->whereKey($number->id)->lockForUpdate()->firstOrFail();
        $sequence = (int) $number->nomor_terakhir + 1;
        $number->update(['nomor_terakhir' => $sequence]);

        return sprintf('%s/%d/%06d', $type, $year, $sequence);
    }
}
