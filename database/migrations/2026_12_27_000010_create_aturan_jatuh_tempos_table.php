<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_jatuh_tempos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('tipe_aturan', 40);
            $table->unsignedInteger('jumlah_hari')->nullable();
            $table->unsignedSmallInteger('tanggal_jatuh_tempo')->nullable();
            $table->smallInteger('pergeseran_bulan')->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenis_pajak_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_jatuh_tempos');
    }
};
