<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekonsiliasi_kas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kasir_id')->constrained('users')->restrictOnDelete();
            $table->date('tanggal');
            $table->unsignedSmallInteger('nomor_shift')->default(1);
            $table->decimal('total_tunai_sistem', 18, 2)->default(0);
            $table->decimal('total_tunai_aktual', 18, 2)->default(0);
            $table->decimal('total_nontunai_sistem', 18, 2)->default(0);
            $table->decimal('total_nontunai_aktual', 18, 2)->default(0);
            $table->decimal('total_selisih', 18, 2)->default(0);
            $table->string('status', 30)->default('DRAFT'); // DRAFT / DITUTUP
            $table->text('catatan')->nullable();
            $table->timestamp('tanggal_buka');
            $table->timestamp('tanggal_tutup')->nullable();
            $table->timestamps();
            $table->unique(['kasir_id', 'tanggal', 'nomor_shift']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_kas');
    }
};
