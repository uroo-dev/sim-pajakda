<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_pembatalans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('billing_id')->nullable()->constrained('billings')->restrictOnDelete();
            $table->foreignId('pembayaran_id')->nullable()->constrained('pembayarans')->restrictOnDelete();
            $table->foreignId('diajukan_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('disetujui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->text('alasan');
            $table->string('status', 30)->default('MENUNGGU'); // MENUNGGU / DISETUJUI / DITOLAK
            $table->timestamp('tanggal_pengajuan');
            $table->timestamp('tanggal_persetujuan')->nullable();
            $table->text('catatan_persetujuan')->nullable();
            $table->timestamps();
            $table->index(['status', 'tanggal_pengajuan']);
        });

        // Pengajuan pembatalan hanya boleh menargetkan satu objek.
    }

    public function down(): void {}
};
