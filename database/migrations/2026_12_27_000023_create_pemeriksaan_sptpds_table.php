<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pemeriksaan_sptpds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sptpd_id')->constrained('sptpds')->restrictOnDelete();
            $table->foreignId('verifikator_id')->constrained('users')->restrictOnDelete();
            $table->string('hasil_pemeriksaan', 30); // SESUAI / KURANG_BAYAR
            $table->decimal('pajak_seharusnya', 18, 2);
            $table->decimal('selisih', 18, 2);
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_pemeriksaan');
            $table->timestamps();
            $table->index(['sptpd_id', 'tanggal_pemeriksaan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemeriksaan_sptpds');
    }
};
