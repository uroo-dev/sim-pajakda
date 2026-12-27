<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('riwayat_dendas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained('billings')->restrictOnDelete();
            $table->foreignId('aturan_denda_id')->constrained('aturan_dendas')->restrictOnDelete();
            $table->unsignedInteger('bulan_keterlambatan');
            $table->decimal('dasar_perhitungan', 18, 2);
            $table->decimal('persentase_snapshot', 9, 4);
            $table->decimal('nominal_denda', 18, 2);
            $table->timestamp('tanggal_perhitungan');
            $table->timestamp('created_at')->nullable();
            $table->index(['billing_id', 'tanggal_perhitungan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('riwayat_dendas');
    }
};
