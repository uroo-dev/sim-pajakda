<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stpds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('periode_pajak_id')->nullable()->constrained('periode_pajaks')->nullOnDelete();
            $table->foreignId('pemeriksaan_sptpd_id')->nullable()->constrained('pemeriksaan_sptpds')->restrictOnDelete();
            $table->foreignId('ketetapan_pajak_id')->nullable()->constrained('ketetapan_pajaks')->restrictOnDelete();
            // FK billing_asal_id ditambahkan di migrasi create_billings_table
            // (tabel billings dibuat setelah stpds, hindari ketergantungan melingkar).
            $table->unsignedBigInteger('billing_asal_id')->nullable();
            $table->string('nomor_stpd', 50)->unique();
            $table->string('jenis_tagihan', 30); // DENDA / KEKURANGAN_PAJAK
            $table->text('dasar_tagihan');
            $table->decimal('jumlah_kekurangan', 18, 2)->default(0);
            $table->decimal('jumlah_denda', 18, 2)->default(0);
            $table->decimal('total_tagihan', 18, 2);
            $table->date('tanggal_terbit');
            $table->date('tanggal_jatuh_tempo');
            $table->foreignId('diterbitkan_oleh')->constrained('users')->restrictOnDelete();
            $table->string('status', 30)->default('DITERBITKAN');
            $table->string('path_dokumen', 500)->nullable();
            $table->timestamps();
            $table->index(['wajib_pajak_id', 'status']);
        });

        // STPD harus mempunyai tepat satu sumber penerbitan.

    }

    public function down(): void {}
};
