<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('billings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('objek_pajak_id')->constrained('objek_pajaks')->restrictOnDelete();
            $table->foreignId('sptpd_id')->nullable()->unique()->constrained('sptpds')->restrictOnDelete();
            $table->foreignId('ketetapan_pajak_id')->nullable()->unique()->constrained('ketetapan_pajaks')->restrictOnDelete();
            $table->foreignId('stpd_id')->nullable()->unique()->constrained('stpds')->restrictOnDelete();
            $table->string('kode_billing', 30)->unique();
            $table->decimal('jumlah_pokok', 18, 2);
            $table->decimal('jumlah_denda', 18, 2)->default(0);
            $table->decimal('jumlah_total', 18, 2);
            $table->timestamp('tanggal_terbit');
            $table->date('tanggal_jatuh_tempo');
            $table->timestamp('masa_berlaku')->nullable();
            $table->string('status', 30)->default('BELUM_BAYAR'); // BELUM_BAYAR / LUNAS / DIBATALKAN
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['wajib_pajak_id', 'status']);
            $table->index(['objek_pajak_id', 'status']);
            $table->index('tanggal_jatuh_tempo');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('billings');
    }
};
