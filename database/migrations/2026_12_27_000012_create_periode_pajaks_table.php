<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('periode_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('kode_periode', 50);
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir');
            $table->date('tanggal_jatuh_tempo');
            $table->string('status', 20)->default('OPEN');
            $table->timestamps();
            $table->unique(['jenis_pajak_id', 'kode_periode']);
            $table->index(['tanggal_mulai', 'tanggal_akhir']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('periode_pajaks');
    }
};
