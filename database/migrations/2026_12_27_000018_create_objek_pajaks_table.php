<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('objek_pajaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wajib_pajak_id')->constrained('wajib_pajaks')->restrictOnDelete();
            $table->foreignId('jenis_pajak_id')->constrained('jenis_pajaks')->restrictOnDelete();
            $table->foreignId('kelurahan_id')->constrained('kelurahans')->restrictOnDelete();
            $table->foreignId('dibuat_oleh')->constrained('users')->restrictOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('nopd', 30)->nullable()->unique();
            $table->string('nama_objek', 200);
            $table->text('alamat_objek');
            $table->string('no_izin', 100)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->jsonb('atribut_tambahan')->nullable();
            $table->date('tanggal_mulai')->nullable();
            $table->date('tanggal_berhenti')->nullable();
            $table->string('status', 30)->default('DRAFT');
            $table->timestamp('tanggal_pendaftaran')->nullable();
            $table->timestamp('tanggal_verifikasi')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->text('alasan_nonaktif')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['wajib_pajak_id', 'status']);
            $table->index(['jenis_pajak_id', 'status']);
            $table->index('kelurahan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('objek_pajaks');
    }
};
