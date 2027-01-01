<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pembayarans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->constrained('billings')->restrictOnDelete();
            $table->foreignId('metode_pembayaran_id')->constrained('metode_pembayarans')->restrictOnDelete();
            $table->foreignId('kasir_id')->constrained('users')->restrictOnDelete();
            $table->string('nomor_transaksi', 50)->unique();
            $table->string('nomor_sts', 50)->nullable()->unique();
            $table->decimal('jumlah_pokok', 18, 2)->default(0);
            $table->decimal('jumlah_denda', 18, 2)->default(0);
            $table->decimal('jumlah_bayar', 18, 2);
            $table->string('referensi_transaksi', 150)->nullable();
            $table->string('path_bukti_bayar', 500)->nullable();
            $table->timestamp('tanggal_bayar');
            $table->string('status', 30)->default('BERHASIL'); // BERHASIL / DIBATALKAN
            $table->timestamps();
            $table->index(['kasir_id', 'tanggal_bayar']);
        });

        // Satu pembayaran berhasil aktif per billing. Pembayaran void dapat dicatat sebagai histori.

    }

    public function down(): void {}
};
