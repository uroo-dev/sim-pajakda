<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nomor_dokumens', function (Blueprint $table) {
            $table->id();
            $table->string('jenis_dokumen', 30);
            $table->unsignedSmallInteger('tahun');
            $table->string('prefix', 50)->nullable();
            $table->unsignedBigInteger('nomor_terakhir')->default(0);
            $table->unsignedSmallInteger('panjang_nomor')->default(6);
            $table->string('format_nomor', 150)->nullable();
            $table->timestamps();
            $table->unique(['jenis_dokumen', 'tahun']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nomor_dokumens');
    }
};
