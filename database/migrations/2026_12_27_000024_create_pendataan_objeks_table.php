<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pendataan_objeks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->foreignId('periode_pajak_id')->nullable()->constrained('periode_pajaks')->nullOnDelete();
            $table->foreignId('petugas_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nomor_pendataan', 50)->unique();
            $table->date('tanggal_pendataan');
            $table->decimal('dasar_pengenaan', 18, 2)->nullable();
            $table->jsonb('detail_perhitungan')->nullable();
            $table->text('hasil_survei')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('status', 30)->default('DRAFT');
            $table->timestamp('tanggal_pengiriman')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->text('catatan_verifikasi')->nullable();
            $table->timestamps();
            $table->index(['objek_pajak_id', 'status']);
            $table->index(['jenis_pajak_id', 'petugas_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pendataan_objeks');
    }
};
