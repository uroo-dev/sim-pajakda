<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aturan_dendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->decimal('persentase_per_bulan', 9, 4);
            $table->decimal('batas_maksimal_persentase', 9, 4)->nullable();
            $table->decimal('batas_maksimal_nominal', 18, 2)->nullable();
            $table->unsignedInteger('masa_tenggang_hari')->default(0);
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenis_pajak_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aturan_dendas');
    }
};
