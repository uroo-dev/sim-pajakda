<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ketetapan_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->foreignId('periode_pajak_id')->nullable()->constrained('periode_pajaks')->nullOnDelete();
            $table->foreignId('pendataan_objek_id')->nullable()->unique()->constrained('pendataan_objeks')->restrictOnDelete();
            $table->foreignId('pemeriksaan_sptpd_id')->nullable()->unique()->constrained('pemeriksaan_sptpds')->restrictOnDelete();
            $table->string('nomor_ketetapan', 50)->unique();
            $table->string('jenis_ketetapan', 30); // SKPD / SKPD_KURANG_BAYAR
            $table->decimal('dasar_pengenaan', 18, 2);
            $table->string('jenis_tarif_snapshot', 30);
            $table->decimal('tarif_snapshot', 18, 4);
            $table->decimal('pajak_pokok', 18, 2);
            $table->decimal('total_ketetapan', 18, 2);
            $table->jsonb('perhitungan_snapshot')->nullable();
            $table->date('tanggal_ketetapan');
            $table->date('tanggal_jatuh_tempo');
            $table->foreignId('ketetapan_sebelumnya_id')->nullable()->constrained('ketetapan_pajaks')->restrictOnDelete();
            $table->foreignId('ditetapkan_oleh')->constrained('users')->restrictOnDelete();
            $table->string('nama_penandatangan', 150)->nullable();
            $table->string('jabatan_penandatangan', 100)->nullable();
            $table->string('status', 30)->default('DITETAPKAN');
            $table->timestamp('dikunci_pada')->nullable();
            $table->string('path_dokumen', 500)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
            $table->index(['wajib_pajak_id', 'status']);
            $table->index(['objek_pajak_id', 'jenis_pajak_id']);
        });

        // Ketetapan normal punya tepat satu sumber; ketetapan pembetulan tidak
        // punya sumber sendiri dan wajib merujuk ketetapan sebelumnya.

        // Ketetapan harus berasal dari pendataan OFFICIAL atau pemeriksaan SPTPD SELF,
        // atau merupakan ketetapan pembetulan yang merujuk ketetapan sebelumnya.

    }

    public function down(): void {}
};
