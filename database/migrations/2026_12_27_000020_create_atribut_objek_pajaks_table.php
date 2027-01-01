<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('atribut_objek_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->string('kode_atribut', 50);
            $table->string('nama_atribut', 150);
            $table->string('tipe_data', 20); // TEXT / NUMBER / DATE / BOOLEAN / JSON
            $table->string('satuan', 30)->nullable();
            $table->boolean('wajib_diisi')->default(false);
            $table->jsonb('aturan_validasi')->nullable();
            $table->unsignedInteger('urutan')->default(0);
            $table->boolean('status')->default(true);
            $table->timestamps();
            $table->unique(['jenis_pajak_id', 'kode_atribut']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atribut_objek_pajaks');
    }
};
