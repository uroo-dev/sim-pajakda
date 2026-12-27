<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_perhitungan_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('kode_aturan', 50);
            $table->string('nama_aturan', 150);
            $table->jsonb('konfigurasi_rumus');
            $table->unsignedInteger('versi')->default(1);
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir')->nullable();
            $table->boolean('status')->default(true);
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['jenis_pajak_id', 'kode_aturan', 'versi'], 'aturan_perhitungan_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_perhitungan_pajaks');
    }
};
