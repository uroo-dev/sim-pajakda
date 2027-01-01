<?php

namespace Tests\Feature;

use App\Models\LampiranObjekPajak;
use App\Models\LampiranWajibPajak;
use App\Models\ObjekPajak;
use App\Models\User;
use App\Models\WajibPajak;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RegistrationLifecycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $admin = User::query()->whereHas('role', fn ($query) => $query->where('kode_role', 'SUPER_ADMIN'))->firstOrFail();
        $this->actingAs($admin);
        Storage::fake('local');
    }

    public function test_web_op_verification_activates_and_issues_a_consistent_nopd(): void
    {
        $objekPajak = ObjekPajak::query()->firstOrFail();
        $objekPajak->wajibPajak()->update(['status' => 'AKTIF']);
        $objekPajak->update(['status' => 'MENUNGGU_VERIFIKASI', 'nopd' => null]);

        $this->post(route('objek-pajak.verify', $objekPajak))->assertRedirect();

        $objekPajak->refresh();
        $this->assertSame('AKTIF', $objekPajak->status);
        $this->assertMatchesRegularExpression('/^NOPD\/\d{4}\/\d{6}$/', (string) $objekPajak->nopd);
    }

    public function test_deleting_draft_wajib_pajak_soft_deletes_record_and_removes_uploaded_file(): void
    {
        $wajibPajak = WajibPajak::query()->firstOrFail();
        $wajibPajak->update(['status' => 'DRAFT']);

        $path = "lampiran/wajib-pajak/{$wajibPajak->id}/identitas.pdf";
        Storage::disk('local')->put($path, 'test document');
        $lampiran = LampiranWajibPajak::query()->create([
            'wajib_pajak_id' => $wajibPajak->id,
            'uploaded_by' => auth()->id(),
            'jenis_lampiran' => 'IDENTITAS',
            'nama_file' => 'identitas.pdf',
            'path_file' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_file' => 14,
        ]);
        Storage::disk('local')->assertExists($lampiran->path_file);

        $this->delete(route('wajib-pajak.destroy', $wajibPajak))->assertRedirect();

        $this->assertSoftDeleted('wajib_pajaks', ['id' => $wajibPajak->id]);
        Storage::disk('local')->assertMissing($lampiran->path_file);
        $this->assertDatabaseHas('lampiran_wajib_pajaks', ['id' => $lampiran->id]);
    }

    public function test_deleting_draft_objek_pajak_soft_deletes_record_and_removes_uploaded_file(): void
    {
        $objekPajak = ObjekPajak::query()->firstOrFail();
        $objekPajak->update(['status' => 'DRAFT']);

        $path = "lampiran/objek-pajak/{$objekPajak->id}/izin.pdf";
        Storage::disk('local')->put($path, 'test document');
        $lampiran = LampiranObjekPajak::query()->create([
            'objek_pajak_id' => $objekPajak->id,
            'uploaded_by' => auth()->id(),
            'jenis_lampiran' => 'IZIN',
            'nama_file' => 'izin.pdf',
            'path_file' => $path,
            'mime_type' => 'application/pdf',
            'ukuran_file' => 14,
        ]);
        Storage::disk('local')->assertExists($lampiran->path_file);

        $this->delete(route('objek-pajak.destroy', $objekPajak))->assertRedirect();

        $this->assertSoftDeleted('objek_pajaks', ['id' => $objekPajak->id]);
        Storage::disk('local')->assertMissing($lampiran->path_file);
        $this->assertDatabaseHas('lampiran_objek_pajaks', ['id' => $lampiran->id]);
    }
}
