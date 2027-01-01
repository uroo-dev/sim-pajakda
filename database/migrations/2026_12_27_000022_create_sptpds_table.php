<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sptpds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->foreignId('periode_pajak_id')->constrained('periode_pajaks')->restrictOnDelete();
            $table->foreignId('aturan_perhitungan_id')->nullable()->constrained('aturan_perhitungan_pajaks')->nullOnDelete();
            $table->string('nomor_sptpd', 50)->unique();
            $table->string('jenis_laporan', 20); // NORMAL / NIHIL / PEMBETULAN
            $table->foreignId('sptpd_sebelumnya_id')->nullable()->constrained('sptpds')->restrictOnDelete();
            $table->unsignedInteger('nomor_revisi')->default(1);
            $table->decimal('dasar_pengenaan', 18, 2)->default(0);
            $table->string('jenis_tarif_snapshot', 30);
            $table->decimal('tarif_snapshot', 18, 4);
            $table->decimal('pajak_terutang', 18, 2);
            $table->jsonb('perhitungan_snapshot')->nullable();
            $table->date('tanggal_jatuh_tempo');
            $table->foreignId('dilaporkan_oleh')->constrained('users')->restrictOnDelete();
            $table->string('dilaporkan_via', 20)->default('PETUGAS'); // PETUGAS / PORTAL
            $table->timestamp('tanggal_lapor')->nullable();
            $table->string('status', 30)->default('DRAFT'); // DRAFT / DILAPORKAN / DIBATALKAN
            $table->timestamps();
            $table->unique(['objek_pajak_id', 'periode_pajak_id', 'nomor_revisi']);
            $table->index(['wajib_pajak_id', 'status']);
        });

        // Satu SPTPD original/nihil aktif per OP dan periode.

        // Validasi nominal dasar agar angka negatif tidak masuk ke dokumen resmi.
    }

    public function down(): void {}
};
