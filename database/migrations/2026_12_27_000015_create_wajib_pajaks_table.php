<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wajib_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained('users')->nullOnDelete();
            $table->foreignId('kelurahan_id')->constrained('kelurahans')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('npwpd', 30)->nullable()->unique();
            $table->string('jenis_wp', 20); // ORANG_PRIBADI / BADAN
            $table->text('nik_encrypted')->nullable();       // ← FIX: dari string(255) ke text
            $table->char('nik_hash', 64)->nullable()->unique();
            $table->string('nib', 50)->nullable()->unique();
            $table->string('npwp', 30)->nullable()->unique();
            $table->string('nama_wp', 200);
            $table->string('nama_penanggung_jawab', 150)->nullable();
            $table->text('alamat');
            $table->string('kode_pos', 10)->nullable();
            $table->string('no_hp', 20);
            $table->string('email', 150)->nullable();
            $table->string('status', 30)->default('DRAFT');
            $table->string('didaftarkan_via', 20)->default('PETUGAS');
            $table->timestamp('tanggal_pendaftaran')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->date('tanggal_aktivasi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->text('alasan_nonaktif')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['nama_wp', 'no_hp']);
            $table->index('status');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wajib_pajaks');
    }
};
