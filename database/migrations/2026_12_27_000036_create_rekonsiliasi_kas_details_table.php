<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekonsiliasi_kas_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rekonsiliasi_id')->constrained('rekonsiliasi_kas')->restrictOnDelete();
            $table->foreignId('pembayaran_id')->unique()->constrained('pembayarans')->restrictOnDelete();
            $table->foreignId('metode_pembayaran_id')->constrained('metode_pembayarans')->restrictOnDelete();
            $table->decimal('jumlah_sistem', 18, 2);
            $table->decimal('jumlah_aktual', 18, 2);
            $table->decimal('selisih', 18, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekonsiliasi_kas_details');
    }
};
