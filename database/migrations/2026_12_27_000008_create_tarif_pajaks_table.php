<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarif_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('jenis_tarif', 30); // PERSENTASE / NOMINAL / PER_UNIT
            $table->decimal('tarif', 18, 4);
            $table->string('satuan', 30)->nullable();
            $table->date('tanggal_mulai');
            $table->date('tanggal_akhir')->nullable();
            $table->text('keterangan')->nullable();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['jenis_pajak_id', 'tanggal_mulai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tarif_pajaks');
    }
};
